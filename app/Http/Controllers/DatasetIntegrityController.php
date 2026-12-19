<?php

namespace App\Http\Controllers;

use App\Models\CorpusEntry;
use App\Models\DatasetSplitEntry;
use App\Models\DatasetVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DatasetIntegrityController extends Controller
{
    public function show(DatasetVersion $version): View
    {
        /*
        |--------------------------------------------------------------------------
        | Chargement de la version et de ses entrées
        |--------------------------------------------------------------------------
        */

        $rows = DatasetSplitEntry::query()
            ->with('corpusEntry')
            ->where('dataset_version_id', $version->id)
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Comptage réel des splits
        |--------------------------------------------------------------------------
        */

        $realTrain = $rows
            ->where('split', 'train')
            ->count();

        $realValidation = $rows
            ->where('split', 'validation')
            ->count();

        $realTest = $rows
            ->where('split', 'test')
            ->count();

        $realTotal = $rows->count();


        /*
        |--------------------------------------------------------------------------
        | Doublons d'affectation
        |--------------------------------------------------------------------------
        |
        | Une même CorpusEntry ne doit apparaître qu'une seule fois
        | dans une version donnée.
        |
        */

        $duplicateAssignments = $rows
            ->groupBy('corpus_entry_id')
            ->filter(
                fn ($group) =>
                    $group->count() > 1
            )
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Paires non validées
        |--------------------------------------------------------------------------
        */

        $nonValidatedEntries = $rows
            ->filter(function ($row) {
                return ! $row->corpusEntry
                    || $row->corpusEntry->status !== 'validated';
            })
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Champs linguistiques vides
        |--------------------------------------------------------------------------
        */

        $emptySource = $rows
            ->filter(function ($row) {
                return ! $row->corpusEntry
                    || trim(
                        (string) $row->corpusEntry->ar_td_latin
                    ) === '';
            })
            ->count();

        $emptyTarget = $rows
            ->filter(function ($row) {
                return ! $row->corpusEntry
                    || trim(
                        (string) $row->corpusEntry->fr
                    ) === '';
            })
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Splits invalides
        |--------------------------------------------------------------------------
        */

        $invalidSplits = $rows
            ->filter(function ($row) {
                return ! in_array(
                    $row->split,
                    [
                        'train',
                        'validation',
                        'test',
                    ],
                    true
                );
            })
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Intégrité pair_hash dans la version
        |--------------------------------------------------------------------------
        |
        | Chaque entrée du dataset doit posséder une identité canonique.
        |
        */

        $missingPairHashes = $rows
            ->filter(function ($row) {
                if (! $row->corpusEntry) {
                    return true;
                }

                return trim(
                    (string) $row->corpusEntry->pair_hash
                ) === '';
            })
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Collisions de pair_hash dans la version
        |--------------------------------------------------------------------------
        |
        | Deux lignes d'une même version ne doivent jamais représenter
        | la même paire canonique.
        |
        */

        $duplicatePairHashes = $rows
            ->filter(
                fn ($row) =>
                    $row->corpusEntry
                    && trim(
                        (string) $row->corpusEntry->pair_hash
                    ) !== ''
            )
            ->groupBy(
                fn ($row) =>
                    (string) $row->corpusEntry->pair_hash
            )
            ->filter(
                fn ($group) =>
                    $group->count() > 1
            )
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Fuite Train / Validation / Test
        |--------------------------------------------------------------------------
        |
        | Une même paire canonique ne doit pas apparaître dans plusieurs
        | splits d'une même version.
        |
        */

        $crossSplitPairLeakage = $rows
            ->filter(
                fn ($row) =>
                    $row->corpusEntry
                    && trim(
                        (string) $row->corpusEntry->pair_hash
                    ) !== ''
            )
            ->groupBy(
                fn ($row) =>
                    (string) $row->corpusEntry->pair_hash
            )
            ->filter(function ($group) {
                return $group
                    ->pluck('split')
                    ->unique()
                    ->count() > 1;
            })
            ->count();


        /*
        |--------------------------------------------------------------------------
        | Cohérence des comptes enregistrés
        |--------------------------------------------------------------------------
        */

        $countsMatch =
            $realTrain === (int) $version->train_count
            && $realValidation === (int) $version->validation_count
            && $realTest === (int) $version->test_count
            && $realTotal === (int) $version->total_entries;


        /*
        |--------------------------------------------------------------------------
        | Intégrité globale du corpus courant
        |--------------------------------------------------------------------------
        |
        | Ces indicateurs concernent le corpus principal actuel.
        | Ils sont exposés séparément de la validité historique d'une
        | version de dataset.
        |
        */

        $corpusTotal = CorpusEntry::count();

        $corpusMissingPairHashes = CorpusEntry::query()
            ->where(function ($query) {
                $query
                    ->whereNull('pair_hash')
                    ->orWhere('pair_hash', '');
            })
            ->count();

        $corpusDistinctPairHashes = CorpusEntry::query()
            ->whereNotNull('pair_hash')
            ->where('pair_hash', '!=', '')
            ->distinct()
            ->count('pair_hash');

        $corpusPairHashCollisionGroups = DB::table('corpus_entries')
            ->select(
                'pair_hash',
                DB::raw('COUNT(*) AS total')
            )
            ->whereNotNull('pair_hash')
            ->where('pair_hash', '!=', '')
            ->groupBy('pair_hash')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        $corpusPairHashIntegrityOk =
            $corpusMissingPairHashes === 0
            && $corpusPairHashCollisionGroups === 0
            && $corpusDistinctPairHashes === $corpusTotal;


        /*
        |--------------------------------------------------------------------------
        | Vérification du corpus_hash de la version
        |--------------------------------------------------------------------------
        |
        | IMPORTANT :
        | On conserve volontairement le même algorithme que celui déjà
        | utilisé dans KÉLOU afin de rester compatible avec les versions
        | de dataset existantes.
        |
        */

        $validatedEntries = CorpusEntry::query()
            ->where('status', 'validated')
            ->orderBy('id')
            ->get([
                'id',
                'updated_at',
            ]);

        $fingerprint = $validatedEntries
            ->map(function ($entry) {
                return $entry->id
                    . ':'
                    . optional(
                        $entry->updated_at
                    )->timestamp;
            })
            ->implode('|');

        $currentCorpusHash = hash(
            'sha256',
            $fingerprint
        );

        $storedCorpusHash =
            (string) $version->corpus_hash;

        $corpusHashMatches =
            $storedCorpusHash !== ''
            && hash_equals(
                $storedCorpusHash,
                $currentCorpusHash
            );


        /*
        |--------------------------------------------------------------------------
        | Résultat global de la version
        |--------------------------------------------------------------------------
        |
        | corpusHashMatches n'est volontairement pas inclus dans isValid :
        | une ancienne version peut rester scientifiquement valide même
        | si le corpus principal a évolué depuis sa génération.
        |
        | En revanche, les problèmes structurels de la version sont
        | bloquants.
        |
        */

        $isValid =
            $duplicateAssignments === 0
            && $nonValidatedEntries === 0
            && $emptySource === 0
            && $emptyTarget === 0
            && $invalidSplits === 0
            && $missingPairHashes === 0
            && $duplicatePairHashes === 0
            && $crossSplitPairLeakage === 0
            && $countsMatch;


        /*
        |--------------------------------------------------------------------------
        | Résumé exploitable par l'interface
        |--------------------------------------------------------------------------
        */

        $integritySummary = [
            'version_valid' => $isValid,
            'counts_match' => $countsMatch,

            'duplicate_assignments' =>
                $duplicateAssignments,

            'non_validated_entries' =>
                $nonValidatedEntries,

            'empty_source' =>
                $emptySource,

            'empty_target' =>
                $emptyTarget,

            'invalid_splits' =>
                $invalidSplits,

            'missing_pair_hashes' =>
                $missingPairHashes,

            'duplicate_pair_hashes' =>
                $duplicatePairHashes,

            'cross_split_pair_leakage' =>
                $crossSplitPairLeakage,

            'current_corpus_pair_hash_integrity' =>
                $corpusPairHashIntegrityOk,

            'corpus_hash_matches' =>
                $corpusHashMatches,
        ];


        /*
        |--------------------------------------------------------------------------
        | Vue
        |--------------------------------------------------------------------------
        */

        return view(
            'datasets.integrity',
            compact(
                'version',

                'realTrain',
                'realValidation',
                'realTest',
                'realTotal',

                'duplicateAssignments',
                'nonValidatedEntries',
                'emptySource',
                'emptyTarget',
                'invalidSplits',

                'missingPairHashes',
                'duplicatePairHashes',
                'crossSplitPairLeakage',

                'countsMatch',

                'corpusTotal',
                'corpusMissingPairHashes',
                'corpusDistinctPairHashes',
                'corpusPairHashCollisionGroups',
                'corpusPairHashIntegrityOk',

                'currentCorpusHash',
                'corpusHashMatches',

                'isValid',
                'integritySummary'
            )
        );
    }
}