<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CorpusSubmission extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Statuts de la soumission
    |--------------------------------------------------------------------------
    */

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_IMPORTED = 'imported';

    /*
    |--------------------------------------------------------------------------
    | Résolution des conflits linguistiques
    |--------------------------------------------------------------------------
    |
    | unresolved       : conflit détecté mais non encore examiné.
    | accepted_variant : conflit examiné et reconnu comme variante légitime.
    | rejected         : conflit examiné et rejeté par l'expert.
    |
    */

    public const CONFLICT_UNRESOLVED = 'unresolved';
    public const CONFLICT_ACCEPTED_VARIANT = 'accepted_variant';
    public const CONFLICT_REJECTED = 'rejected';

    /*
    |--------------------------------------------------------------------------
    | Attributs assignables
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'source',
        'target_fr',
        'source_normalized',
        'pair_hash',

        'entry_type',
        'domain',
        'register',
        'notes',

        'source_origin',
        'reference_origin',
        'collector',
        'validator',

        'status',
        'rejection_reason',
        'validated_at',
        'imported_at',

        'duplicate_exact',
        'source_conflict',
        'source_word_count',

        /*
         * Traçabilité de la résolution d'un conflit linguistique.
         */
        'conflict_resolution',
        'conflict_resolution_reason',
        'conflict_resolved_at',
        'conflict_resolved_by',

        'eligible_for_training',
        'is_independent_evaluation',
        'campaign_code',

        'created_by',
        'validated_by',
    ];

    /*
    |--------------------------------------------------------------------------
    | Casts
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'duplicate_exact' => 'boolean',
        'source_conflict' => 'boolean',

        'eligible_for_training' => 'boolean',
        'is_independent_evaluation' => 'boolean',

        'validated_at' => 'datetime',
        'imported_at' => 'datetime',
        'conflict_resolved_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relations
    |--------------------------------------------------------------------------
    */

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    public function validatedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'validated_by'
        );
    }

    /**
     * Expert/utilisateur ayant pris la décision concernant
     * le conflit linguistique.
     */
    public function conflictResolvedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'conflict_resolved_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers relatifs au statut
    |--------------------------------------------------------------------------
    */

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isValidated(): bool
    {
        return $this->status === self::STATUS_VALIDATED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isImported(): bool
    {
        return $this->status === self::STATUS_IMPORTED;
    }

    /*
    |--------------------------------------------------------------------------
    | Protection des données d'évaluation
    |--------------------------------------------------------------------------
    */

    public function isIndependentEvaluation(): bool
    {
        return (bool) $this->is_independent_evaluation;
    }

    /*
    |--------------------------------------------------------------------------
    | Gestion scientifique des conflits
    |--------------------------------------------------------------------------
    */

    /**
     * Indique qu'un conflit de traduction a été détecté
     * et qu'aucune décision scientifique n'a encore été prise.
     */
    public function hasUnresolvedConflict(): bool
    {
        return $this->source_conflict
            && (
                $this->conflict_resolution === null
                || $this->conflict_resolution === ''
                || $this->conflict_resolution === self::CONFLICT_UNRESOLVED
            );
    }

    /**
     * Indique qu'un conflit détecté a été examiné et reconnu
     * comme une variante linguistique légitime.
     */
    public function hasAcceptedVariant(): bool
    {
        return $this->source_conflict
            && $this->conflict_resolution === self::CONFLICT_ACCEPTED_VARIANT;
    }

    /**
     * Indique qu'un conflit détecté a été examiné
     * et explicitement rejeté.
     */
    public function hasRejectedConflict(): bool
    {
        return $this->source_conflict
            && $this->conflict_resolution === self::CONFLICT_REJECTED;
    }

    /**
     * Indique si un conflit détecté a fait l'objet
     * d'une décision humaine explicite.
     */
    public function isConflictResolved(): bool
    {
        if (!$this->source_conflict) {
            return true;
        }

        return in_array(
            $this->conflict_resolution,
            [
                self::CONFLICT_ACCEPTED_VARIANT,
                self::CONFLICT_REJECTED,
            ],
            true
        );
    }

    /**
     * Vérifie qu'une variante acceptée dispose d'une
     * traçabilité scientifique minimale.
     */
    public function hasCompleteConflictResolutionTrace(): bool
    {
        if (!$this->source_conflict) {
            return true;
        }

        if (!$this->isConflictResolved()) {
            return false;
        }

        return filled($this->conflict_resolution_reason)
            && $this->conflict_resolved_at !== null
            && $this->conflict_resolved_by !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | Éligibilité scientifique
    |--------------------------------------------------------------------------
    */

    /**
     * Une soumission peut être scientifiquement validée si :
     *
     * - elle n'est pas déjà importée ;
     * - elle n'est pas un doublon exact ;
     * - elle n'appartient pas à une évaluation indépendante ;
     * - elle est éligible à l'entraînement ;
     * - elle ne contient pas de conflit non résolu ;
     * - un conflit rejeté ne peut jamais être validé ;
     * - une variante acceptée possède une traçabilité complète.
     */
    public function canBeScientificallyValidated(): bool
    {
        if ($this->isImported()) {
            return false;
        }

        if ($this->duplicate_exact) {
            return false;
        }

        if ($this->isIndependentEvaluation()) {
            return false;
        }

        if (!$this->eligible_for_training) {
            return false;
        }

        if (!$this->source_conflict) {
            return true;
        }

        if ($this->hasUnresolvedConflict()) {
            return false;
        }

        if ($this->hasRejectedConflict()) {
            return false;
        }

        return $this->hasAcceptedVariant()
            && $this->hasCompleteConflictResolutionTrace();
    }

    /*
    |--------------------------------------------------------------------------
    | Import vers le corpus officiel
    |--------------------------------------------------------------------------
    */

    /**
     * Détermine si la soumission satisfait les règles générales
     * permettant son import dans le corpus officiel.
     *
     * Le service CorpusSubmissionImportService reste l'autorité finale :
     * cette méthode est principalement utilisée comme helper métier/UI.
     */
    public function canBeImportedIntoCorpus(): bool
    {
        if (!$this->isValidated()) {
            return false;
        }

        if (!$this->eligible_for_training) {
            return false;
        }

        if ($this->isIndependentEvaluation()) {
            return false;
        }

        if ($this->duplicate_exact) {
            return false;
        }

        /*
         * Aucun conflit :
         * comportement historique conservé.
         */
        if (!$this->source_conflict) {
            return true;
        }

        /*
         * Un conflit n'est importable que s'il a été explicitement
         * reconnu comme variante linguistique légitime et si la
         * décision est entièrement traçable.
         */
        return $this->hasAcceptedVariant()
            && $this->hasCompleteConflictResolutionTrace();
    }
}