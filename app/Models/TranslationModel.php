<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TranslationModel extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'version',
        'architecture',
        'framework',

        'dataset_version_id',

        // Campagne expérimentale
        'experimental_campaign_id',

        'source_language',
        'target_language',

        'status',
        'is_active',

        'epochs',
        'batch_size',
        'learning_rate',
        'embedding_dim',
        'hidden_dim',
        'num_layers',
        'num_heads',
        'dropout',

        'bleu_score',
        'chrf_score',
        'ter_score',

        'training_loss',
        'validation_loss',

        'training_duration_seconds',
        'trained_at',

        'model_path',
        'tokenizer_path',
        'config_path',

        'seed',

        'hyperparameters',
        'metrics',

        'description',
        'notes',

        'created_by',
    ];


    protected $casts = [
        /*
        |--------------------------------------------------------------------------
        | État
        |--------------------------------------------------------------------------
        */

        'is_active' => 'boolean',


        /*
        |--------------------------------------------------------------------------
        | Dates
        |--------------------------------------------------------------------------
        */

        'trained_at' => 'datetime',


        /*
        |--------------------------------------------------------------------------
        | JSON
        |--------------------------------------------------------------------------
        */

        'hyperparameters' => 'array',

        'metrics' => 'array',


        /*
        |--------------------------------------------------------------------------
        | Valeurs numériques
        |--------------------------------------------------------------------------
        */

        'learning_rate' => 'decimal:10',

        'dropout' => 'decimal:4',

        'bleu_score' => 'decimal:4',

        'chrf_score' => 'decimal:4',

        'ter_score' => 'decimal:4',

        'training_loss' => 'decimal:6',

        'validation_loss' => 'decimal:6',
    ];


    /*
    |--------------------------------------------------------------------------
    | Dataset utilisé par l'expérience
    |--------------------------------------------------------------------------
    */

    public function datasetVersion()
    {
        return $this->belongsTo(
            DatasetVersion::class
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Campagne expérimentale
    |--------------------------------------------------------------------------
    |
    | Une expérience peut appartenir à une campagne.
    | Les anciennes expériences individuelles peuvent rester nulles.
    |
    */

    public function experimentalCampaign()
    {
        return $this->belongsTo(
            ExperimentalCampaign::class
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Créateur de l'expérience
    |--------------------------------------------------------------------------
    */

    public function creator()
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }


    public function translationHistories()
{
    return $this->hasMany(
        TranslationHistory::class
    );
}
}