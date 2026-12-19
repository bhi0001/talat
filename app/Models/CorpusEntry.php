<?php

namespace App\Models;

use App\Services\CorpusPairIdentityService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CorpusEntry extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Statuts du corpus
    |--------------------------------------------------------------------------
    |
    | Ces constantes évitent de disperser des chaînes de caractères
    | dans les contrôleurs et services.
    |
    */

    public const STATUS_PENDING = 'pending';

    public const STATUS_VALIDATED = 'validated';

    public const STATUS_REJECTED = 'rejected';


    /*
    |--------------------------------------------------------------------------
    | Attributs assignables
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'external_id',
        'idx',
        'ar_td_latin',
        'fr',
        'pair_hash',
        'status',
        'domain',
        'register',
        'quality_score',
        'issues',
        'suggestions',
        'source',
        'source_type',
        'created_by',
        'validated_by',
        'validated_at',
    ];


    /*
    |--------------------------------------------------------------------------
    | Casts
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'quality_score' => 'decimal:2',
        'issues' => 'array',
        'suggestions' => 'array',
        'validated_at' => 'datetime',
    ];


    /*
    |--------------------------------------------------------------------------
    | Protection de l'identité de paire
    |--------------------------------------------------------------------------
    |
    | À chaque création ou modification Eloquent, le hash de la paire
    | linguistique est recalculé à partir de :
    |
    |     arabe tchadien romanisé + français
    |
    | Le calcul est centralisé dans CorpusPairIdentityService.
    |
    | Cela protège :
    |
    |     CorpusEntry::create(...)
    |     $entry->update(...)
    |     $entry->save()
    |
    */

    protected static function booted(): void
    {
        static::saving(function (CorpusEntry $entry): void {

            /*
             * Ne pas calculer l'identité tant que les deux segments
             * linguistiques ne sont pas disponibles.
             */

            if (
                $entry->ar_td_latin === null
                || $entry->fr === null
            ) {
                return;
            }

            /** @var CorpusPairIdentityService $identity */
            $identity =
                app(
                    CorpusPairIdentityService::class
                );

            $entry->pair_hash =
                $identity->hash(
                    (string) $entry->ar_td_latin,
                    (string) $entry->fr
                );
        });
    }


    /*
    |--------------------------------------------------------------------------
    | Relations
    |--------------------------------------------------------------------------
    */

    /**
     * Utilisateur ayant créé l'entrée.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }


    /**
     * Utilisateur ayant validé l'entrée.
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'validated_by'
        );
    }


    /**
     * Historique des validations scientifiques.
     */
    public function validations(): HasMany
    {
        return $this->hasMany(
            CorpusValidation::class
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Helpers métier
    |--------------------------------------------------------------------------
    */

    /**
     * L'entrée est-elle en attente de validation ?
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }


    /**
     * L'entrée est-elle validée scientifiquement ?
     */
    public function isValidated(): bool
    {
        return $this->status === self::STATUS_VALIDATED;
    }


    /**
     * L'entrée est-elle rejetée ?
     */
    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }


    /**
     * L'entrée possède-t-elle une paire linguistique complète ?
     */
    public function hasCompletePair(): bool
    {
        return filled($this->ar_td_latin)
            && filled($this->fr);
    }


    /**
     * L'entrée possède-t-elle une identité de paire calculée ?
     */
    public function hasPairHash(): bool
    {
        return filled($this->pair_hash);
    }


    /**
     * L'entrée peut-elle être considérée comme exploitable
     * dans un corpus scientifique validé ?
     */
    public function isScientificallyUsable(): bool
    {
        return $this->isValidated()
            && $this->hasCompletePair()
            && $this->hasPairHash();
    }
}