<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslationHistory extends Model
{
    use HasFactory;


    protected $fillable = [
        'user_id',
        'translation_model_id',

        'source_text',
        'translated_text',

        'architecture',
        'tokenizer',
        'decoding',
        'beam_size',

        'inference_duration_seconds',
        'unknown_token_count',

        'rating',
        'feedback',
        'suggested_translation',

        'metadata',
    ];


    protected $casts = [
        'beam_size' => 'integer',

        'inference_duration_seconds' =>
            'decimal:6',

        'unknown_token_count' =>
            'integer',

        'metadata' => 'array',
    ];


    /*
    |--------------------------------------------------------------------------
    | Utilisateur
    |--------------------------------------------------------------------------
    */

    public function user()
    {
        return $this->belongsTo(
            User::class
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Modèle de traduction utilisé
    |--------------------------------------------------------------------------
    */

    public function translationModel()
    {
        return $this->belongsTo(
            TranslationModel::class
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isPositive(): bool
    {
        return $this->rating === 'positive';
    }


    public function isNegative(): bool
    {
        return $this->rating === 'negative';
    }
}