<?php

namespace App\Http\Controllers;

use App\Models\ApplicationSetting;
use App\Models\CorpusEntry;
use App\Models\DatasetSplitEntry;
use App\Models\DatasetVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DatasetPreparationController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Liste des versions Dataset
    |--------------------------------------------------------------------------
    */
    public function index(): View
    {
        $validatedCount = CorpusEntry::query()
            ->where('status', 'validated')
            ->count();

        $versions = DatasetVersion::query()
            ->latest()
            ->take(10)
            ->get();

        $settings = [
            'seed' =>
                (int) ApplicationSetting::getValue(
                    'dataset.seed',
                    2026
                ),

            'train_ratio' =>
                (float) ApplicationSetting::getValue(
                    'dataset.train_ratio',
                    0.80
                ),

            'validation_ratio' =>
                (float) ApplicationSetting::getValue(
                    'dataset.validation_ratio',
                    0.10
                ),

            'test_ratio' =>
                (float) ApplicationSetting::getValue(
                    'dataset.test_ratio',
                    0.10
                ),
        ];

        return view(
            'datasets.index',
            compact(
                'validatedCount',
                'versions',
                'settings'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Génération reproductible du Dataset
    |--------------------------------------------------------------------------
    */
    public function generate(
        Request $request
    ): RedirectResponse {
        /*
        |--------------------------------------------------------------------------
        | Seed
        |--------------------------------------------------------------------------
        */
        $validated = $request->validate([
            'seed' => [
                'nullable',
                'integer',
                'min:1',
                'max:999999999',
            ],
        ]);

        $seed = (int) (
            $validated['seed']
            ?? ApplicationSetting::getValue(
                'dataset.seed',
                2026
            )
        );

        /*
        |--------------------------------------------------------------------------
        | Ratios configurés
        |--------------------------------------------------------------------------
        */
        $trainRatio = (float)
            ApplicationSetting::getValue(
                'dataset.train_ratio',
                0.80
            );

        $validationRatio = (float)
            ApplicationSetting::getValue(
                'dataset.validation_ratio',
                0.10
            );

        $testRatio = (float)
            ApplicationSetting::getValue(
                'dataset.test_ratio',
                0.10
            );

        /*
        |--------------------------------------------------------------------------
        | Validation des ratios
        |--------------------------------------------------------------------------
        */
        if (
            $trainRatio <= 0
            || $validationRatio <= 0
            || $testRatio <= 0
        ) {
            return back()->with(
                'error',
                'Les proportions Train, Validation et Test doivent être strictement positives.'
            );
        }

        $totalRatio =
            $trainRatio
            + $validationRatio
            + $testRatio;

        if (
            abs(
                $totalRatio - 1.0
            ) > 0.0001
        ) {
            return back()->with(
                'error',
                'La somme Train + Validation + Test doit être exactement égale à 100 %.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Corpus validé
        |--------------------------------------------------------------------------
        */
        $entries = CorpusEntry::query()
            ->where(
                'status',
                'validated'
            )
            ->orderBy('id')
            ->get([
                'id',
                'pair_hash',
                'updated_at',
            ]);

        if ($entries->isEmpty()) {
            return back()->with(
                'error',
                'Aucune paire validée n’est disponible.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Contrôle d'intégrité pair_hash AVANT génération
        |--------------------------------------------------------------------------
        */
        $validatedTotal = $entries->count();

        $missingPairHashes = $entries
            ->filter(
                fn ($entry) =>
                    trim(
                        (string) $entry->pair_hash
                    ) === ''
            )
            ->count();

        $distinctPairHashes = $entries
            ->pluck('pair_hash')
            ->filter(
                fn ($hash) =>
                    trim(
                        (string) $hash
                    ) !== ''
            )
            ->unique()
            ->count();

        $collisionGroups = $entries
            ->filter(
                fn ($entry) =>
                    trim(
                        (string) $entry->pair_hash
                    ) !== ''
            )
            ->groupBy('pair_hash')
            ->filter(
                fn ($group) =>
                    $group->count() > 1
            )
            ->count();

        if (
            $missingPairHashes > 0
            || $collisionGroups > 0
            || $distinctPairHashes !== $validatedTotal
        ) {
            return back()->with(
                'error',
                sprintf(
                    'Génération refusée : intégrité du corpus validé incorrecte. Total=%d, hash distincts=%d, hash manquants=%d, collisions=%d.',
                    $validatedTotal,
                    $distinctPairHashes,
                    $missingPairHashes,
                    $collisionGroups
                )
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Empreinte du corpus
        |--------------------------------------------------------------------------
        |
        | Toute modification ou ajout d'une paire change l'empreinte.
        |
        */
        $corpusFingerprint = $entries
            ->map(
                function ($entry) {
                    return
                        $entry->id
                        . ':'
                        . $entry->pair_hash
                        . ':'
                        . optional(
                            $entry->updated_at
                        )->timestamp;
                }
            )
            ->implode('|');

        $corpusHash = hash(
            'sha256',
            $corpusFingerprint
        );

        /*
        |--------------------------------------------------------------------------
        | Tri déterministe
        |--------------------------------------------------------------------------
        |
        | Même corpus + même seed = même ordre.
        |
        */
        $ordered = $entries
            ->sortBy(
                function ($entry) use ($seed) {
                    return hash(
                        'sha256',
                        $seed
                        . ':'
                        . $entry->pair_hash
                    );
                }
            )
            ->values();

        $total = $ordered->count();

        /*
        |--------------------------------------------------------------------------
        | Calcul des tailles des splits
        |--------------------------------------------------------------------------
        */
        $trainCount = (int) floor(
            $total
            * $trainRatio
        );

        $validationCount = (int) floor(
            $total
            * $validationRatio
        );

        /*
        |--------------------------------------------------------------------------
        | Le reste est affecté au test
        |--------------------------------------------------------------------------
        */
        $testCount =
            $total
            - $trainCount
            - $validationCount;

        /*
        |--------------------------------------------------------------------------
        | Sécurité structurelle
        |--------------------------------------------------------------------------
        */
        if (
            $trainCount < 1
            || $validationCount < 1
            || $testCount < 1
        ) {
            return back()->with(
                'error',
                'Le corpus est insuffisant pour produire les trois ensembles Train, Validation et Test avec les proportions configurées.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Création atomique
        |--------------------------------------------------------------------------
        */
        DB::transaction(
            function () use (
                $seed,
                $corpusHash,
                $ordered,
                $total,
                $trainCount,
                $validationCount,
                $testCount,
                $trainRatio,
                $validationRatio,
                $testRatio
            ) {
                /*
                |--------------------------------------------------------------------------
                | Version du Dataset
                |--------------------------------------------------------------------------
                */
                $version = DatasetVersion::create([
                    'name' =>
                        'KÉLOU-'
                        . now()->format(
                            'Ymd-His'
                        ),

                    'seed' =>
                        $seed,

                    'train_ratio' =>
                        $trainRatio,

                    'validation_ratio' =>
                        $validationRatio,

                    'test_ratio' =>
                        $testRatio,

                    'total_entries' =>
                        $total,

                    'train_count' =>
                        $trainCount,

                    'validation_count' =>
                        $validationCount,

                    'test_count' =>
                        $testCount,

                    'corpus_hash' =>
                        $corpusHash,

                    'generated_by' =>
                        auth()->id(),

                    'generated_at' =>
                        now(),
                ]);

                /*
                |--------------------------------------------------------------------------
                | Génération des splits
                |--------------------------------------------------------------------------
                */
                $rows = [];

                foreach (
                    $ordered
                    as $index => $entry
                ) {
                    if (
                        $index
                        < $trainCount
                    ) {
                        $split =
                            'train';

                    } elseif (
                        $index
                        <
                        (
                            $trainCount
                            + $validationCount
                        )
                    ) {
                        $split =
                            'validation';

                    } else {
                        $split =
                            'test';
                    }

                    $rows[] = [
                        'dataset_version_id' =>
                            $version->id,

                        'corpus_entry_id' =>
                            $entry->id,

                        'split' =>
                            $split,

                        'created_at' =>
                            now(),

                        'updated_at' =>
                            now(),
                    ];

                    /*
                    |--------------------------------------------------------------------------
                    | Insertion par lots
                    |--------------------------------------------------------------------------
                    */
                    if (
                        count($rows)
                        >= 500
                    ) {
                        DatasetSplitEntry::insert(
                            $rows
                        );

                        $rows = [];
                    }
                }

                if (
                    ! empty($rows)
                ) {
                    DatasetSplitEntry::insert(
                        $rows
                    );
                }
            }
        );

        return redirect()
            ->route(
                'datasets.preview'
            )
            ->with(
                'success',
                sprintf(
                    'Dataset généré avec succès : %d paires uniques, Train %.2f %%, Validation %.2f %%, Test %.2f %%, seed %d.',
                    $total,
                    $trainRatio * 100,
                    $validationRatio * 100,
                    $testRatio * 100,
                    $seed
                )
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Prévisualisation de la dernière version
    |--------------------------------------------------------------------------
    */
    public function preview(): View
    {
        $version = DatasetVersion::query()
            ->latest()
            ->first();

        return view(
            'datasets.preview',
            compact(
                'version'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Export CSV
    |--------------------------------------------------------------------------
    */
    public function exportCsv(
        DatasetVersion $version,
        string $split
    ): StreamedResponse {
        abort_unless(
            in_array(
                $split,
                [
                    'train',
                    'validation',
                    'test',
                ],
                true
            ),
            404
        );

        $filename =
            strtolower(
                $version->name
            )
            . "_{$split}.csv";

        return response()->streamDownload(
            function () use (
                $version,
                $split
            ) {
                $handle = fopen(
                    'php://output',
                    'w'
                );

                /*
                |--------------------------------------------------------------------------
                | BOM UTF-8
                |--------------------------------------------------------------------------
                */
                fwrite(
                    $handle,
                    "\xEF\xBB\xBF"
                );

                /*
                |--------------------------------------------------------------------------
                | En-tête CSV
                |--------------------------------------------------------------------------
                */
                fputcsv(
                    $handle,
                    [
                        'id',
                        'ar_td_latin',
                        'fr',
                        'domain',
                        'register',
                        'quality_score',
                        'pair_hash',
                    ],
                    ';'
                );

                /*
                |--------------------------------------------------------------------------
                | Export par lots
                |--------------------------------------------------------------------------
                */
                DatasetSplitEntry::query()
                    ->with(
                        'corpusEntry'
                    )
                    ->where(
                        'dataset_version_id',
                        $version->id
                    )
                    ->where(
                        'split',
                        $split
                    )
                    ->orderBy('id')
                    ->chunk(
                        500,
                        function ($rows)
                        use ($handle) {
                            foreach (
                                $rows
                                as $row
                            ) {
                                $entry =
                                    $row
                                        ->corpusEntry;

                                if (! $entry) {
                                    continue;
                                }

                                fputcsv(
                                    $handle,
                                    [
                                        $entry->id,
                                        $entry->ar_td_latin,
                                        $entry->fr,
                                        $entry->domain,
                                        $entry->register,
                                        $entry->quality_score,
                                        $entry->pair_hash,
                                    ],
                                    ';'
                                );
                            }
                        }
                    );

                fclose(
                    $handle
                );
            },
            $filename,
            [
                'Content-Type' =>
                    'text/csv; charset=UTF-8',
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Export JSON
    |--------------------------------------------------------------------------
    */
    public function exportJson(
        DatasetVersion $version,
        string $split
    ): StreamedResponse {
        abort_unless(
            in_array(
                $split,
                [
                    'train',
                    'validation',
                    'test',
                ],
                true
            ),
            404
        );

        $rows = DatasetSplitEntry::query()
            ->with(
                'corpusEntry'
            )
            ->where(
                'dataset_version_id',
                $version->id
            )
            ->where(
                'split',
                $split
            )
            ->orderBy('id')
            ->get()
            ->map(
                function ($row) {
                    $entry =
                        $row
                            ->corpusEntry;

                    if (! $entry) {
                        return null;
                    }

                    return [
                        'id' =>
                            $entry->id,

                        'ar_td_latin' =>
                            $entry->ar_td_latin,

                        'fr' =>
                            $entry->fr,

                        'domain' =>
                            $entry->domain,

                        'register' =>
                            $entry->register,

                        'quality_score' =>
                            $entry->quality_score,

                        'pair_hash' =>
                            $entry->pair_hash,
                    ];
                }
            )
            ->filter()
            ->values();

        $filename =
            strtolower(
                $version->name
            )
            . "_{$split}.json";

        return response()->streamDownload(
            function () use ($rows) {
                echo json_encode(
                    $rows,
                    JSON_PRETTY_PRINT
                    | JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
                );
            },
            $filename,
            [
                'Content-Type' =>
                    'application/json; charset=UTF-8',
            ]
        );
    }
}