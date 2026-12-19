<?php

namespace App\Http\Controllers;

use App\Models\ApplicationSetting;
use App\Models\CorpusEntry;
use App\Models\CorpusImport;
use App\Models\CorpusSource;
use App\Models\DatasetVersion;
use App\Models\EnrichmentBatch;
use App\Models\EnrichmentCandidate;
use App\Models\ExperimentalCampaign;
use App\Models\PreprocessedEntry;
use App\Models\PreprocessingRun;
use App\Models\TranslationHistory;
use App\Models\TranslationModel;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    public function index(): View
    {
        /*
        |--------------------------------------------------------------------------
        | Statistiques générales du corpus principal
        |--------------------------------------------------------------------------
        */

        $totalCorpus = CorpusEntry::count();

        $uniquePairHashes = CorpusEntry::query()
            ->whereNotNull('pair_hash')
            ->where('pair_hash', '!=', '')
            ->distinct()
            ->count('pair_hash');

        $missingPairHashes = CorpusEntry::query()
            ->where(function ($query) {
                $query
                    ->whereNull('pair_hash')
                    ->orWhere('pair_hash', '');
            })
            ->count();

        $pairHashCollisionGroups = DB::table('corpus_entries')
            ->select(
                'pair_hash',
                DB::raw('COUNT(*) AS total')
            )
            ->whereNotNull('pair_hash')
            ->where('pair_hash', '!=', '')
            ->groupBy('pair_hash')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        $pairHashCollisionRows = DB::table('corpus_entries')
            ->select(
                'pair_hash',
                DB::raw('COUNT(*) AS total')
            )
            ->whereNotNull('pair_hash')
            ->where('pair_hash', '!=', '')
            ->groupBy('pair_hash')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->sum(
                fn ($row) =>
                    max(
                        0,
                        (int) $row->total - 1
                    )
            );

        $pairHashIntegrityOk =
            $missingPairHashes === 0
            && $pairHashCollisionGroups === 0
            && $uniquePairHashes === $totalCorpus;

        $general = [
            'total' => $totalCorpus,

            'validated' =>
                CorpusEntry::where(
                    'status',
                    'validated'
                )->count(),

            'pending' =>
                CorpusEntry::where(
                    'status',
                    'pending'
                )->count(),

            'rejected' =>
                CorpusEntry::where(
                    'status',
                    'rejected'
                )->count(),

            'avg_quality' =>
                round(
                    (float) CorpusEntry::avg(
                        'quality_score'
                    ),
                    2
                ),

            'enriched' =>
                CorpusEntry::where(
                    'source_type',
                    'enrichment'
                )->count(),

            'unique_pairs' =>
                $uniquePairHashes,

            'missing_pair_hashes' =>
                $missingPairHashes,

            'pair_hash_collision_groups' =>
                $pairHashCollisionGroups,

            'pair_hash_collision_rows' =>
                $pairHashCollisionRows,

            'pair_hash_integrity_ok' =>
                $pairHashIntegrityOk,
        ];


        /*
        |--------------------------------------------------------------------------
        | Répartition par statut
        |--------------------------------------------------------------------------
        */

        $byStatus = CorpusEntry::query()
            ->select(
                'status',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('status')
            ->orderByDesc('total')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Répartition par domaine
        |--------------------------------------------------------------------------
        */

        $byDomain = CorpusEntry::query()
            ->select(
                'domain',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('domain')
            ->orderByDesc('total')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Répartition par registre
        |--------------------------------------------------------------------------
        */

        $byRegister = CorpusEntry::query()
            ->select(
                'register',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('register')
            ->orderByDesc('total')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Répartition par source
        |--------------------------------------------------------------------------
        */

        $bySource = CorpusEntry::query()
            ->select(
                'source',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('source')
            ->orderByDesc('total')
            ->take(15)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Répartition par type de source
        |--------------------------------------------------------------------------
        */

        $bySourceType = CorpusEntry::query()
            ->select(
                'source_type',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('source_type')
            ->orderByDesc('total')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Longueur des phrases sources
        |--------------------------------------------------------------------------
        */

        $lengths = [
            '1_4' => 0,
            '5_7' => 0,
            '8_15' => 0,
            '16_25' => 0,
            '26_40' => 0,
            'over_40' => 0,
        ];

        CorpusEntry::query()
            ->select([
                'id',
                'ar_td_latin',
            ])
            ->orderBy('id')
            ->chunkById(
                1000,
                function ($entries) use (&$lengths) {
                    foreach ($entries as $entry) {
                        $text = trim(
                            (string) $entry->ar_td_latin
                        );

                        $parts = preg_split(
                            '/\s+/u',
                            $text,
                            -1,
                            PREG_SPLIT_NO_EMPTY
                        );

                        $count = is_array($parts)
                            ? count($parts)
                            : 0;

                        if ($count <= 4) {
                            $lengths['1_4']++;
                        } elseif ($count <= 7) {
                            $lengths['5_7']++;
                        } elseif ($count <= 15) {
                            $lengths['8_15']++;
                        } elseif ($count <= 25) {
                            $lengths['16_25']++;
                        } elseif ($count <= 40) {
                            $lengths['26_40']++;
                        } else {
                            $lengths['over_40']++;
                        }
                    }
                }
            );


        /*
        |--------------------------------------------------------------------------
        | Indicateurs de renforcement
        |--------------------------------------------------------------------------
        */

        $totalEntriesForRates = max(
            1,
            $general['total']
        );

        $shortEntries =
            $lengths['1_4'];

        $recommendedEntries =
            $lengths['8_15']
            + $lengths['16_25'];

        $shortRate = round(
            (
                $shortEntries
                / $totalEntriesForRates
            ) * 100,
            1
        );

        $recommendedRate = round(
            (
                $recommendedEntries
                / $totalEntriesForRates
            ) * 100,
            1
        );


        /*
        |--------------------------------------------------------------------------
        | Domaine non classé
        |--------------------------------------------------------------------------
        */

        $unclassifiedDomain = $byDomain
            ->first(
                function ($item) {
                    return (
                        $item->domain === 'non_classe'
                        || $item->domain === null
                        || $item->domain === ''
                    );
                }
            );

        $unclassifiedCount = (int) (
            $unclassifiedDomain->total
            ?? 0
        );

        $unclassifiedRate = round(
            (
                $unclassifiedCount
                / $totalEntriesForRates
            ) * 100,
            1
        );


        /*
        |--------------------------------------------------------------------------
        | Domaines sous-représentés
        |--------------------------------------------------------------------------
        */

        $domainPriorities = $byDomain
            ->filter(
                function ($item)
                use ($totalEntriesForRates) {
                    $domain = $item->domain;

                    if (
                        $domain === null
                        || $domain === ''
                        || $domain === 'non_classe'
                    ) {
                        return false;
                    }

                    $percentage =
                        (
                            (int) $item->total
                            / $totalEntriesForRates
                        ) * 100;

                    return $percentage < 5;
                }
            )
            ->map(
                function ($item)
                use ($totalEntriesForRates) {
                    $percentage = round(
                        (
                            (int) $item->total
                            / $totalEntriesForRates
                        ) * 100,
                        1
                    );

                    return [
                        'domain' =>
                            $item->domain,

                        'total' =>
                            (int) $item->total,

                        'percentage' =>
                            $percentage,
                    ];
                }
            )
            ->sortBy('percentage')
            ->values();


        /*
        |--------------------------------------------------------------------------
        | Imports du corpus
        |--------------------------------------------------------------------------
        */

        $imports = [
            'count' =>
                CorpusImport::count(),

            'completed' =>
                CorpusImport::where(
                    'status',
                    'completed'
                )->count(),

            'failed' =>
                CorpusImport::where(
                    'status',
                    'failed'
                )->count(),

            'processing' =>
                CorpusImport::where(
                    'status',
                    'processing'
                )->count(),

            'total_rows' =>
                (int) CorpusImport::sum(
                    'total_rows'
                ),

            'imported_rows' =>
                (int) CorpusImport::sum(
                    'imported_rows'
                ),

            'duplicate_rows' =>
                (int) CorpusImport::sum(
                    'duplicate_rows'
                ),

            'rejected_rows' =>
                (int) CorpusImport::sum(
                    'rejected_rows'
                ),
        ];

        $imports['duplicate_rate'] =
            $imports['total_rows'] > 0
                ? round(
                    (
                        $imports['duplicate_rows']
                        / $imports['total_rows']
                    ) * 100,
                    2
                )
                : 0.0;

        $imports['acceptance_rate'] =
            $imports['total_rows'] > 0
                ? round(
                    (
                        $imports['imported_rows']
                        / $imports['total_rows']
                    ) * 100,
                    2
                )
                : 0.0;

        $imports['rejection_rate'] =
            $imports['total_rows'] > 0
                ? round(
                    (
                        $imports['rejected_rows']
                        / $imports['total_rows']
                    ) * 100,
                    2
                )
                : 0.0;

        $recentImports = CorpusImport::query()
            ->latest('id')
            ->take(10)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Renforcement du corpus
        |--------------------------------------------------------------------------
        */

        $enrichment = [
            'sources' =>
                CorpusSource::count(),

            'batches' =>
                EnrichmentBatch::count(),

            'candidates' =>
                EnrichmentCandidate::count(),

            'pending' =>
                EnrichmentCandidate::where(
                    'status',
                    'pending'
                )->count(),

            'validated' =>
                EnrichmentCandidate::where(
                    'status',
                    'validated'
                )->count(),

            'rejected' =>
                EnrichmentCandidate::where(
                    'status',
                    'rejected'
                )->count(),

            'duplicates' =>
                EnrichmentCandidate::where(
                    'status',
                    'duplicate'
                )->count(),

            'duplicate_flags' =>
                EnrichmentCandidate::where(
                    'is_duplicate',
                    true
                )->count(),
        ];

        $enrichment['duplicate_rate'] =
            $enrichment['candidates'] > 0
                ? round(
                    (
                        $enrichment['duplicates']
                        / $enrichment['candidates']
                    ) * 100,
                    2
                )
                : 0.0;

        $enrichment['validation_rate'] =
            $enrichment['candidates'] > 0
                ? round(
                    (
                        $enrichment['validated']
                        / $enrichment['candidates']
                    ) * 100,
                    2
                )
                : 0.0;

        $enrichmentByStatus =
            EnrichmentCandidate::query()
                ->select(
                    'status',
                    DB::raw(
                        'COUNT(*) as total'
                    )
                )
                ->groupBy('status')
                ->orderByDesc('total')
                ->get();


        /*
        |--------------------------------------------------------------------------
        | Historique des lots d'enrichissement
        |--------------------------------------------------------------------------
        */

        $batchTotals = [
            'total_rows' =>
                (int) EnrichmentBatch::sum(
                    'total_rows'
                ),

            'accepted_rows' =>
                (int) EnrichmentBatch::sum(
                    'accepted_rows'
                ),

            'duplicate_rows' =>
                (int) EnrichmentBatch::sum(
                    'duplicate_rows'
                ),

            'rejected_rows' =>
                (int) EnrichmentBatch::sum(
                    'rejected_rows'
                ),
        ];

        $recentBatches = EnrichmentBatch::query()
            ->with('source')
            ->latest('id')
            ->take(10)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Dataset / NLP
        |--------------------------------------------------------------------------
        */

        $ml = [
            'dataset_versions' =>
                DatasetVersion::count(),

            'preprocessing_runs' =>
                PreprocessingRun::count(),

            'preprocessed_entries' =>
                PreprocessedEntry::count(),

            'imports' =>
                CorpusImport::count(),

            'translation_models' =>
                TranslationModel::count(),

            'completed_models' =>
                TranslationModel::where(
                    'status',
                    'completed'
                )->count(),

            'campaigns' =>
                ExperimentalCampaign::count(),

            'translations' =>
                TranslationHistory::count(),
        ];


        /*
        |--------------------------------------------------------------------------
        | Dernier Dataset
        |--------------------------------------------------------------------------
        */

        $latestDataset = DatasetVersion::query()
            ->latest('id')
            ->first();


        /*
        |--------------------------------------------------------------------------
        | Modèle actif
        |--------------------------------------------------------------------------
        */

        $activeModel = TranslationModel::query()
            ->where(
                'is_active',
                true
            )
            ->where(
                'status',
                'completed'
            )
            ->latest('id')
            ->first();


        /*
        |--------------------------------------------------------------------------
        | Meilleurs modèles selon BLEU
        |--------------------------------------------------------------------------
        */

        $bestModels = TranslationModel::query()
            ->where(
                'status',
                'completed'
            )
            ->whereNotNull(
                'bleu_score'
            )
            ->orderByDesc(
                'bleu_score'
            )
            ->take(10)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Paramètres scientifiques actuels
        |--------------------------------------------------------------------------
        */

        $scientificSettings = [
            'dataset' => [
                'train_ratio' =>
                    (float)
                    ApplicationSetting::getValue(
                        'dataset.train_ratio',
                        0.80
                    ),

                'validation_ratio' =>
                    (float)
                    ApplicationSetting::getValue(
                        'dataset.validation_ratio',
                        0.10
                    ),

                'test_ratio' =>
                    (float)
                    ApplicationSetting::getValue(
                        'dataset.test_ratio',
                        0.10
                    ),

                'seed' =>
                    (int)
                    ApplicationSetting::getValue(
                        'dataset.seed',
                        2026
                    ),
            ],

            'tokenizer' => [
                'type' =>
                    ApplicationSetting::getValue(
                        'tokenizer.type',
                        'sentencepiece'
                    ),

                'source_vocab_size' =>
                    (int)
                    ApplicationSetting::getValue(
                        'tokenizer.source_vocab_size',
                        2000
                    ),

                'target_vocab_size' =>
                    (int)
                    ApplicationSetting::getValue(
                        'tokenizer.target_vocab_size',
                        2000
                    ),
            ],

            'training' => [
                'epochs' =>
                    (int)
                    ApplicationSetting::getValue(
                        'training.epochs',
                        20
                    ),

                'batch_size' =>
                    (int)
                    ApplicationSetting::getValue(
                        'training.batch_size',
                        32
                    ),

                'learning_rate' =>
                    (float)
                    ApplicationSetting::getValue(
                        'training.learning_rate',
                        0.0001
                    ),

                'embedding_dim' =>
                    (int)
                    ApplicationSetting::getValue(
                        'training.embedding_dim',
                        256
                    ),

                'hidden_dim' =>
                    (int)
                    ApplicationSetting::getValue(
                        'training.hidden_dim',
                        1024
                    ),

                'num_layers' =>
                    (int)
                    ApplicationSetting::getValue(
                        'training.num_layers',
                        2
                    ),

                'num_heads' =>
                    (int)
                    ApplicationSetting::getValue(
                        'training.num_heads',
                        8
                    ),

                'dropout' =>
                    (float)
                    ApplicationSetting::getValue(
                        'training.dropout',
                        0.1
                    ),
            ],

            'inference' => [
                'decoding' =>
                    ApplicationSetting::getValue(
                        'inference.decoding',
                        'beam'
                    ),

                'beam_size' =>
                    (int)
                    ApplicationSetting::getValue(
                        'inference.beam_size',
                        5
                    ),

                'length_penalty' =>
                    (float)
                    ApplicationSetting::getValue(
                        'inference.length_penalty',
                        0.8
                    ),

                'no_repeat_ngram_size' =>
                    (int)
                    ApplicationSetting::getValue(
                        'inference.no_repeat_ngram_size',
                        3
                    ),

                'max_translation_length' =>
                    (int)
                    ApplicationSetting::getValue(
                        'inference.max_translation_length',
                        80
                    ),
            ],
        ];


        /*
        |--------------------------------------------------------------------------
        | Campagnes récentes
        |--------------------------------------------------------------------------
        */

        $recentCampaigns =
            ExperimentalCampaign::query()
                ->latest('id')
                ->take(5)
                ->get();


        /*
        |--------------------------------------------------------------------------
        | Derniers enrichissements
        |--------------------------------------------------------------------------
        */

        $recentCandidates =
            EnrichmentCandidate::query()
                ->with('batch.source')
                ->latest()
                ->take(10)
                ->get();


        /*
        |--------------------------------------------------------------------------
        | Santé globale des données
        |--------------------------------------------------------------------------
        */

        $dataHealth = [
            'corpus_total' =>
                $general['total'],

            'unique_pairs' =>
                $general['unique_pairs'],

            'missing_pair_hashes' =>
                $general['missing_pair_hashes'],

            'pair_hash_collision_groups' =>
                $general[
                    'pair_hash_collision_groups'
                ],

            'pair_hash_integrity_ok' =>
                $general[
                    'pair_hash_integrity_ok'
                ],

            'import_duplicates_blocked' =>
                $imports['duplicate_rows'],

            'enrichment_duplicates_detected' =>
                $enrichment['duplicates'],

            'corpus_growth_from_imports' =>
                $imports['imported_rows'],

            'corpus_growth_from_enrichment' =>
                $general['enriched'],
        ];


        /*
        |--------------------------------------------------------------------------
        | Vue
        |--------------------------------------------------------------------------
        */

        return view(
            'statistics.index',
            compact(
                'general',
                'byStatus',
                'byDomain',
                'byRegister',
                'bySource',
                'bySourceType',

                'lengths',

                'imports',
                'recentImports',

                'enrichment',
                'enrichmentByStatus',
                'batchTotals',
                'recentBatches',

                'ml',

                'recentCandidates',

                'shortRate',
                'recommendedRate',

                'domainPriorities',
                'unclassifiedCount',
                'unclassifiedRate',

                'latestDataset',
                'activeModel',
                'bestModels',
                'scientificSettings',
                'recentCampaigns',

                'dataHealth'
            )
        );
    }
}