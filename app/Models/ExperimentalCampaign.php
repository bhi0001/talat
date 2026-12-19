<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExperimentalCampaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',

        'dataset_version_id',

        'epochs',
        'batch_size',
        'learning_rate',

        'embedding_dim',
        'hidden_dim',
        'num_layers',
        'num_heads',
        'dropout',

        'seed',

        'status',

        'description',

        'created_by',
    ];


    protected $casts = [
        /*
        |--------------------------------------------------------------------------
        | Paramètres numériques
        |--------------------------------------------------------------------------
        */

        'learning_rate' => 'decimal:10',

        'dropout' => 'decimal:4',
    ];


    /*
    |--------------------------------------------------------------------------
    | Dataset de référence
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
    | Expériences générées par la campagne
    |--------------------------------------------------------------------------
    |
    | Exemple :
    |
    | Campaign #1
    |   ├── Seq2Seq LSTM
    |   ├── Seq2Seq + Attention
    |   └── Transformer
    |
    */

    public function translationModels()
    {
        return $this->hasMany(
            TranslationModel::class
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Créateur de la campagne
    |--------------------------------------------------------------------------
    */

    public function creator()
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }
}