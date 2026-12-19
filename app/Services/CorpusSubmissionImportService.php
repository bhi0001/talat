<?php

namespace App\Services;

use App\Models\CorpusEntry;
use App\Models\CorpusSubmission;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Throwable;

class CorpusSubmissionImportService
{
    public function __construct(
        private readonly CorpusPairIdentityService $pairIdentityService
    ) {
    }

    /**
     * Vérifie si une proposition peut être transférée
     * vers le corpus officiel.
     *
     * @throws DomainException
     */
    public function assertImportable(
        CorpusSubmission $submission
    ): void {
        if ($submission->status !== 'validated') {
            throw new DomainException(
                'La proposition doit être validée avant son import dans le corpus officiel.'
            );
        }

        if (! $submission->eligible_for_training) {
            throw new DomainException(
                'Cette proposition n’est pas éligible à l’entraînement et ne peut pas être importée dans le corpus officiel d’apprentissage.'
            );
        }

        if ($submission->is_independent_evaluation) {
            throw new DomainException(
                'Import interdit : cette proposition appartient à une évaluation indépendante.'
            );
        }

        if ($submission->duplicate_exact) {
            throw new DomainException(
                'Import interdit : cette proposition est identifiée comme un doublon exact.'
            );
        }

        /*
         * Un conflit de source n'est pas nécessairement une erreur :
         * une même forme en arabe tchadien romanisé peut avoir plusieurs
         * traductions françaises légitimes.
         *
         * L'import n'est toutefois permis que si cette variante a été
         * explicitement acceptée et si la décision humaine est entièrement
         * traçable.
         */
        if ($submission->source_conflict) {
            if (! $submission->hasAcceptedVariant()) {
                throw new DomainException(
                    'Import interdit : le conflit de traduction n’a pas été accepté comme variante légitime.'
                );
            }

            if (! $submission->hasCompleteConflictResolutionTrace()) {
                throw new DomainException(
                    'Import interdit : la résolution du conflit est incomplète. Une justification, un responsable et une date de résolution sont obligatoires.'
                );
            }
        }

        if (
            blank($submission->source)
            || blank($submission->target_fr)
        ) {
            throw new DomainException(
                'La paire linguistique est incomplète.'
            );
        }

        $pairHash = $this->officialPairHash(
            $submission
        );

        if (
            CorpusEntry::query()
                ->where('pair_hash', $pairHash)
                ->exists()
        ) {
            throw new DomainException(
                'Import interdit : cette paire linguistique existe déjà dans le corpus officiel.'
            );
        }
    }

    /**
     * Calcule l'identité canonique officielle de la paire.
     */
    public function officialPairHash(
        CorpusSubmission $submission
    ): string {
        return $this->pairIdentityService->hash(
            (string) $submission->source,
            (string) $submission->target_fr
        );
    }

    /**
     * Importe une proposition validée vers corpus_entries.
     *
     * Garanties :
     * - import uniquement d'une proposition scientifiquement admissible ;
     * - protection contre les doublons ;
     * - identité canonique commune avec corpus_entries ;
     * - conservation des métadonnées scientifiques ;
     * - traçabilité de l'import ;
     * - atomicité transactionnelle.
     *
     * @throws DomainException
     * @throws Throwable
     */
    public function import(
        CorpusSubmission $submission,
        ?int $userId = null
    ): CorpusEntry {
        return DB::transaction(
            function () use (
                $submission,
                $userId
            ): CorpusEntry {
                /*
                 * Recharge la soumission depuis la base afin de travailler
                 * sur l'état le plus récent disponible.
                 *
                 * Sur PostgreSQL/MySQL, lockForUpdate limite les courses
                 * concurrentes sur la même soumission.
                 *
                 * Sur SQLite, la contrainte UNIQUE de corpus_entries.pair_hash
                 * constitue la dernière défense contre un double import.
                 */
                $lockedSubmission =
                    CorpusSubmission::query()
                        ->whereKey(
                            $submission->getKey()
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                $this->assertImportable(
                    $lockedSubmission
                );

                $domain =
                    filled($lockedSubmission->domain)
                        ? (string) $lockedSubmission->domain
                        : 'non_classe';

                $register =
                    filled($lockedSubmission->register)
                        ? (string) $lockedSubmission->register
                        : 'general';

                /*
                 * Le hash officiel est calculé une seule fois avec
                 * CorpusPairIdentityService.
                 */
                $officialPairHash =
                    $this->officialPairHash(
                        $lockedSubmission
                    );

                try {
                    /*
                     * pair_hash n'est volontairement pas fourni ici.
                     *
                     * CorpusEntry::booted() le recalc calcule avec le même
                     * CorpusPairIdentityService. Cela permet de vérifier
                     * ensuite que les deux couches utilisent effectivement
                     * la même identité canonique.
                     */
                    $entry = CorpusEntry::create([
                        'ar_td_latin' =>
                            $lockedSubmission->source,

                        'fr' =>
                            $lockedSubmission->target_fr,

                        'status' =>
                            CorpusEntry::STATUS_VALIDATED,

                        'domain' =>
                            $domain,

                        'register' =>
                            $register,

                        'quality_score' =>
                            null,

                        'issues' =>
                            null,

                        'suggestions' =>
                            null,

                        'source' =>
                            filled(
                                $lockedSubmission->source_origin
                            )
                                ? (string) $lockedSubmission->source_origin
                                : 'Interface KÉLOU',

                        'source_type' =>
                            'corpus_submission',

                        'created_by' =>
                            $lockedSubmission->created_by
                            ?? $userId,

                        'validated_by' =>
                            $lockedSubmission->validated_by
                            ?? $userId,

                        'validated_at' =>
                            $lockedSubmission->validated_at
                            ?? now(),
                    ]);
                } catch (QueryException $exception) {
                    /*
                     * Important :
                     * on évite volontairement une nouvelle requête SQL ici.
                     *
                     * Sous PostgreSQL, une violation de contrainte peut rendre
                     * la transaction courante invalide jusqu'au rollback.
                     */
                    if (
                        $this->isUniqueConstraintViolation(
                            $exception
                        )
                    ) {
                        throw new DomainException(
                            'Import interrompu : cette paire existe déjà dans le corpus officiel.',
                            previous: $exception
                        );
                    }

                    throw $exception;
                }

                /*
                 * La création de CorpusEntry doit obligatoirement produire
                 * une identité canonique.
                 */
                if (blank($entry->pair_hash)) {
                    throw new DomainException(
                        'L’identité de la paire linguistique n’a pas pu être générée.'
                    );
                }

                /*
                 * Contrôle scientifique fort :
                 * la soumission et l'entrée officielle doivent avoir
                 * exactement la même identité canonique.
                 */
                if (
                    ! hash_equals(
                        $officialPairHash,
                        (string) $entry->pair_hash
                    )
                ) {
                    throw new DomainException(
                        'Incohérence détectée : le hash de la soumission et celui du corpus officiel ne correspondent pas.'
                    );
                }

                /*
                 * Synchronisation définitive de la proposition avec
                 * l'identité officielle.
                 *
                 * imported_at constitue la trace temporelle de l'intégration
                 * dans corpus_entries.
                 *
                 * forceFill est volontaire afin de garantir l'enregistrement
                 * de ces champs même si la configuration $fillable évolue.
                 */
                $lockedSubmission
                    ->forceFill([
                        'pair_hash' =>
                            $officialPairHash,

                        'status' =>
                            'imported',

                        'imported_at' =>
                            now(),
                    ])
                    ->save();

                /*
                 * Vérification défensive après sauvegarde.
                 */
                $lockedSubmission->refresh();

                if ($lockedSubmission->status !== 'imported') {
                    throw new DomainException(
                        'L’import a créé l’entrée officielle, mais le statut de la proposition n’a pas pu être finalisé.'
                    );
                }

                if ($lockedSubmission->imported_at === null) {
                    throw new DomainException(
                        'L’import a été effectué sans horodatage imported_at.'
                    );
                }

                if (
                    ! hash_equals(
                        (string) $entry->pair_hash,
                        (string) $lockedSubmission->pair_hash
                    )
                ) {
                    throw new DomainException(
                        'Incohérence détectée après import : les identités de la proposition et de l’entrée officielle diffèrent.'
                    );
                }

                /*
                 * Synchronise également l'instance fournie au service
                 * afin que le contrôleur dispose immédiatement du nouvel état.
                 */
                $submission->refresh();

                return $entry->fresh();
            }
        );
    }

    /**
     * Vérification simple exploitable par l'interface.
     */
    public function canImport(
        CorpusSubmission $submission
    ): bool {
        try {
            $this->assertImportable(
                $submission
            );

            return true;
        } catch (DomainException) {
            return false;
        }
    }

    /**
     * Détermine si une QueryException correspond à une violation
     * d'une contrainte d'unicité.
     *
     * SQLSTATE :
     * - PostgreSQL : 23505
     * - SQLite/MySQL : généralement 23000
     */
    private function isUniqueConstraintViolation(
        QueryException $exception
    ): bool {
        $sqlState = (string) (
            $exception->errorInfo[0]
            ?? $exception->getCode()
        );

        $driverCode = (int) (
            $exception->errorInfo[1]
            ?? 0
        );

        /*
         * PostgreSQL : SQLSTATE 23505 = unique_violation.
         * MySQL/MariaDB : code pilote 1062 = duplicate entry.
         * SQLSTATE 23000 n'est pas suffisant à lui seul car il couvre
         * plusieurs violations de contraintes d'intégrité.
         */
        if (
            $sqlState === '23505'
            || $driverCode === 1062
        ) {
            return true;
        }

        $message = mb_strtolower(
            $exception->getMessage(),
            'UTF-8'
        );

        return str_contains($message, 'unique constraint')
            || str_contains($message, 'unique violation')
            || str_contains($message, 'duplicate entry')
            || str_contains($message, 'is not unique');
    }
}