<?php

namespace App\Services;

use App\Models\CorpusEntry;
use App\Models\CorpusSubmission;
use DomainException;
use Illuminate\Support\Facades\DB;

class CorpusSubmissionService
{
    public function __construct(
        private readonly CorpusPairIdentityService $pairIdentityService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Normalisation
    |--------------------------------------------------------------------------
    */

    /**
     * Normalisation canonique de la source.
     */
    public function normalizeSource(?string $value): string
    {
        return $this->pairIdentityService->normalize(
            (string) $value
        );
    }

    /**
     * Normalisation d'affichage de la cible française.
     *
     * La casse est conservée ici.
     * L'identité technique de la paire reste exclusivement gérée
     * par CorpusPairIdentityService.
     */
    public function normalizeTarget(?string $value): string
    {
        $value = trim(
            (string) $value
        );

        return preg_replace(
            '/\s+/u',
            ' ',
            $value
        ) ?? '';
    }

    /**
     * Hash canonique officiel utilisé dans KÉLOU.
     */
    public function makePairHash(
        string $source,
        string $target
    ): string {
        return $this->pairIdentityService->hash(
            $source,
            $target
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Analyse de la source
    |--------------------------------------------------------------------------
    */

    public function countSourceWords(
        string $source
    ): int {
        $normalized = $this->normalizeSource(
            $source
        );

        if ($normalized === '') {
            return 0;
        }

        $parts = preg_split(
            '/\s+/u',
            $normalized,
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        return count(
            $parts ?: []
        );
    }

    public function detectEntryType(
        string $source
    ): string {
        $count = $this->countSourceWords(
            $source
        );

        if ($count <= 1) {
            return 'single_word';
        }

        if ($count <= 5) {
            return 'short_sentence';
        }

        if ($count <= 12) {
            return 'medium_sentence';
        }

        return 'long_sentence';
    }

    /*
    |--------------------------------------------------------------------------
    | Détection des doublons exacts
    |--------------------------------------------------------------------------
    */

    /**
     * Vérifie l'existence d'une paire exacte dans :
     *
     * - le corpus officiel ;
     * - les propositions déjà collectées.
     *
     * La comparaison textuelle de secours permet également
     * de détecter d'anciennes propositions éventuellement créées
     * avec une convention historique de pair_hash.
     */
    public function exactPairExists(
        string $source,
        string $target
    ): bool {
        $hash = $this->makePairHash(
            $source,
            $target
        );

        if (
            CorpusEntry::query()
                ->where('pair_hash', $hash)
                ->exists()
        ) {
            return true;
        }

        if (
            CorpusSubmission::query()
                ->where('pair_hash', $hash)
                ->exists()
        ) {
            return true;
        }

        return CorpusSubmission::query()
            ->get([
                'source',
                'target_fr',
            ])
            ->contains(
                fn (CorpusSubmission $submission): bool =>
                    $this->pairIdentityService->samePair(
                        (string) $submission->source,
                        (string) $submission->target_fr,
                        $source,
                        $target
                    )
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Détection des conflits linguistiques
    |--------------------------------------------------------------------------
    */

    /**
     * Détecte si une même source possède déjà une traduction différente.
     *
     * Un conflit n'est pas automatiquement une erreur linguistique.
     * Il signifie qu'une expertise humaine est nécessaire afin de
     * déterminer s'il s'agit :
     *
     * - d'une variante légitime ;
     * - d'une polysémie ;
     * - d'une différence de registre/contexte ;
     * - ou d'une traduction incorrecte.
     */
    public function sourceHasConflict(
        string $source,
        string $target
    ): bool {
        $normalizedSource =
            $this->pairIdentityService->normalize(
                $source
            );

        $normalizedTarget =
            $this->pairIdentityService->normalize(
                $target
            );

        /*
         * Recherche d'abord dans le corpus officiel.
         */
        $corpusConflict = CorpusEntry::query()
            ->get([
                'ar_td_latin',
                'fr',
            ])
            ->contains(
                function (CorpusEntry $entry) use (
                    $normalizedSource,
                    $normalizedTarget
                ): bool {
                    return
                        $this->pairIdentityService->normalize(
                            (string) $entry->ar_td_latin
                        ) === $normalizedSource
                        &&
                        $this->pairIdentityService->normalize(
                            (string) $entry->fr
                        ) !== $normalizedTarget;
                }
            );

        if ($corpusConflict) {
            return true;
        }

        /*
         * Puis dans la zone de collecte/staging.
         */
        return CorpusSubmission::query()
            ->get([
                'source',
                'target_fr',
            ])
            ->contains(
                function (CorpusSubmission $submission) use (
                    $normalizedSource,
                    $normalizedTarget
                ): bool {
                    return
                        $this->pairIdentityService->normalize(
                            (string) $submission->source
                        ) === $normalizedSource
                        &&
                        $this->pairIdentityService->normalize(
                            (string) $submission->target_fr
                        ) !== $normalizedTarget;
                }
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Préparation d'une nouvelle proposition
    |--------------------------------------------------------------------------
    */

    public function prepare(
        array $data
    ): array {
        $source = trim(
            (string) ($data['source'] ?? '')
        );

        $target = $this->normalizeTarget(
            $data['target_fr'] ?? ''
        );

        $normalizedSource =
            $this->normalizeSource(
                $source
            );

        $wordCount =
            $this->countSourceWords(
                $source
            );

        $detectedType =
            $this->detectEntryType(
                $source
            );

        $requestedEntryType =
            (string) (
                $data['entry_type']
                ?? 'auto'
            );

        $entryType =
            $requestedEntryType === 'auto'
                ? $detectedType
                : $requestedEntryType;

        $pairHash =
            $this->makePairHash(
                $source,
                $target
            );

        $duplicateExact =
            $this->exactPairExists(
                $source,
                $target
            );

        $sourceConflict =
            $this->sourceHasConflict(
                $source,
                $target
            );

        $isIndependentEvaluation =
            (bool) (
                $data['is_independent_evaluation']
                ?? false
            );

        /*
         * Les données réservées à une évaluation indépendante
         * ne doivent jamais devenir éligibles à l'entraînement.
         */
        $eligibleForTraining =
            $isIndependentEvaluation
                ? false
                : (bool) (
                    $data['eligible_for_training']
                    ?? true
                );

        /*
         * Important :
         * les données de résolution de conflit sont des métadonnées
         * scientifiques contrôlées par le serveur.
         *
         * Elles ne sont jamais acceptées directement depuis le formulaire
         * de création afin d'empêcher une proposition de se déclarer
         * elle-même "accepted_variant".
         */
        return array_merge(
            $data,
            [
                'source' =>
                    $source,

                'target_fr' =>
                    $target,

                'source_normalized' =>
                    $normalizedSource,

                'pair_hash' =>
                    $pairHash,

                'source_word_count' =>
                    $wordCount,

                'entry_type' =>
                    $entryType,

                'duplicate_exact' =>
                    $duplicateExact,

                'source_conflict' =>
                    $sourceConflict,

                'conflict_resolution' =>
                    CorpusSubmission::CONFLICT_UNRESOLVED,

                'conflict_resolution_reason' =>
                    null,

                'conflict_resolved_at' =>
                    null,

                'conflict_resolved_by' =>
                    null,

                'eligible_for_training' =>
                    $eligibleForTraining,

                'is_independent_evaluation' =>
                    $isIndependentEvaluation,
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Création
    |--------------------------------------------------------------------------
    */

    public function create(
        array $data
    ): CorpusSubmission {
        $prepared =
            $this->prepare(
                $data
            );

        return DB::transaction(
            function () use ($prepared): CorpusSubmission {
                return CorpusSubmission::create(
                    $prepared
                );
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Acceptation d'une variante linguistique
    |--------------------------------------------------------------------------
    */

    /**
     * Accepte scientifiquement un conflit comme variante légitime.
     *
     * La proposition n'est pas automatiquement validée ni importée :
     * elle devient simplement admissible à l'étape de validation humaine.
     */
    public function acceptConflictAsVariant(
        CorpusSubmission $submission,
        int $userId,
        string $reason
    ): CorpusSubmission {
        $reason = trim(
            $reason
        );

        if ($reason === '') {
            throw new DomainException(
                'Une justification scientifique est obligatoire pour accepter une variante.'
            );
        }

        return DB::transaction(
            function () use (
                $submission,
                $userId,
                $reason
            ): CorpusSubmission {
                /** @var CorpusSubmission $lockedSubmission */
                $lockedSubmission =
                    CorpusSubmission::query()
                        ->whereKey(
                            $submission->id
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                if ($lockedSubmission->isImported()) {
                    throw new DomainException(
                        'Une proposition déjà importée ne peut plus faire l’objet d’une résolution de conflit.'
                    );
                }

                if (!$lockedSubmission->source_conflict) {
                    throw new DomainException(
                        'Aucun conflit linguistique n’est détecté pour cette proposition.'
                    );
                }

                if ($lockedSubmission->duplicate_exact) {
                    throw new DomainException(
                        'Un doublon exact ne peut pas être accepté comme variante linguistique.'
                    );
                }

                if ($lockedSubmission->isIndependentEvaluation()) {
                    throw new DomainException(
                        'Une donnée réservée à une évaluation indépendante ne peut pas être intégrée au processus d’acceptation des variantes.'
                    );
                }

                if (!$lockedSubmission->eligible_for_training) {
                    throw new DomainException(
                        'Cette proposition n’est pas éligible à l’entraînement.'
                    );
                }

                $lockedSubmission->forceFill([
                    'conflict_resolution' =>
                        CorpusSubmission::CONFLICT_ACCEPTED_VARIANT,

                    'conflict_resolution_reason' =>
                        $reason,

                    'conflict_resolved_at' =>
                        now(),

                    'conflict_resolved_by' =>
                        $userId,

                    /*
                     * Une variante acceptée revient au workflow
                     * de validation scientifique normale.
                     */
                    'status' =>
                        CorpusSubmission::STATUS_PENDING,

                    'rejection_reason' =>
                        null,

                    'validated_at' =>
                        null,

                    'validated_by' =>
                        null,
                ]);

                $lockedSubmission->save();

                $submission->refresh();

                return $lockedSubmission->fresh();
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Rejet d'un conflit linguistique
    |--------------------------------------------------------------------------
    */

    /**
     * Rejette scientifiquement une proposition après examen
     * de son conflit de traduction.
     */
    public function rejectConflict(
        CorpusSubmission $submission,
        int $userId,
        string $reason
    ): CorpusSubmission {
        $reason = trim(
            $reason
        );

        if ($reason === '') {
            throw new DomainException(
                'Une justification scientifique est obligatoire pour rejeter un conflit.'
            );
        }

        return DB::transaction(
            function () use (
                $submission,
                $userId,
                $reason
            ): CorpusSubmission {
                /** @var CorpusSubmission $lockedSubmission */
                $lockedSubmission =
                    CorpusSubmission::query()
                        ->whereKey(
                            $submission->id
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                if ($lockedSubmission->isImported()) {
                    throw new DomainException(
                        'Une proposition déjà importée ne peut plus être rejetée pour conflit.'
                    );
                }

                if (!$lockedSubmission->source_conflict) {
                    throw new DomainException(
                        'Aucun conflit linguistique n’est détecté pour cette proposition.'
                    );
                }

                $lockedSubmission->forceFill([
                    'conflict_resolution' =>
                        CorpusSubmission::CONFLICT_REJECTED,

                    'conflict_resolution_reason' =>
                        $reason,

                    'conflict_resolved_at' =>
                        now(),

                    'conflict_resolved_by' =>
                        $userId,

                    'status' =>
                        CorpusSubmission::STATUS_REJECTED,

                    /*
                     * On conserve également le motif dans le champ
                     * historique général de rejet.
                     */
                    'rejection_reason' =>
                        $reason,

                    'validated_at' =>
                        null,

                    'validated_by' =>
                        null,
                ]);

                $lockedSubmission->save();

                $submission->refresh();

                return $lockedSubmission->fresh();
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Retour d'une résolution à l'état non résolu
    |--------------------------------------------------------------------------
    */

    /**
     * Permet d'annuler une décision de conflit avant import,
     * notamment lorsqu'une expertise complémentaire est nécessaire.
     */
    public function resetConflictResolution(
        CorpusSubmission $submission
    ): CorpusSubmission {
        return DB::transaction(
            function () use ($submission): CorpusSubmission {
                /** @var CorpusSubmission $lockedSubmission */
                $lockedSubmission =
                    CorpusSubmission::query()
                        ->whereKey(
                            $submission->id
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                if ($lockedSubmission->isImported()) {
                    throw new DomainException(
                        'La résolution d’une proposition déjà importée ne peut plus être réinitialisée.'
                    );
                }

                if (!$lockedSubmission->source_conflict) {
                    throw new DomainException(
                        'Cette proposition ne possède aucun conflit linguistique.'
                    );
                }

                $lockedSubmission->forceFill([
                    'conflict_resolution' =>
                        CorpusSubmission::CONFLICT_UNRESOLVED,

                    'conflict_resolution_reason' =>
                        null,

                    'conflict_resolved_at' =>
                        null,

                    'conflict_resolved_by' =>
                        null,

                    'status' =>
                        CorpusSubmission::STATUS_PENDING,

                    'rejection_reason' =>
                        null,

                    'validated_at' =>
                        null,

                    'validated_by' =>
                        null,
                ]);

                $lockedSubmission->save();

                $submission->refresh();

                return $lockedSubmission->fresh();
            }
        );
    }
}