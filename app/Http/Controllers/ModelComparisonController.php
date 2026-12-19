<?php

namespace App\Http\Controllers;

use App\Models\TranslationModel;
use Illuminate\View\View;

class ModelComparisonController extends Controller
{
    public function index(): View
    {
        /*
        |--------------------------------------------------------------------------
        | Modèles terminés
        |--------------------------------------------------------------------------
        */

        $models = TranslationModel::query()
            ->with('datasetVersion')
            ->where('status', 'completed')
            ->orderBy('created_at')
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Enrichissement des informations
        |--------------------------------------------------------------------------
        */

        $models->each(function (TranslationModel $model) {

            /*
            |--------------------------------------------------------------------------
            | Nom lisible de l'architecture
            |--------------------------------------------------------------------------
            */

            $model->architecture_label = match (
                $model->architecture
            ) {
                'seq2seq_lstm' =>
                    'Seq2Seq LSTM',

                'seq2seq_attention' =>
                    'Seq2Seq + Attention',

                'transformer' =>
                    'Transformer',

                default =>
                    $model->architecture,
            };


            /*
            |--------------------------------------------------------------------------
            | Nombre de paramètres
            |--------------------------------------------------------------------------
            |
            | Cette information est stockée dans metrics.json
            | puis enregistrée dans la colonne metrics.
            |
            */

            $model->total_parameters_value = data_get(
                $model->metrics,
                'total_parameters'
            );


            /*
            |--------------------------------------------------------------------------
            | Durée formatée
            |--------------------------------------------------------------------------
            */

            $duration = (
                $model->training_duration_seconds
                ?? 0
            );

            $hours = intdiv(
                $duration,
                3600
            );

            $minutes = intdiv(
                $duration % 3600,
                60
            );

            $seconds = (
                $duration
                % 60
            );

            $model->duration_formatted = sprintf(
                '%02d:%02d:%02d',
                $hours,
                $minutes,
                $seconds
            );
        });


        /*
        |--------------------------------------------------------------------------
        | Meilleurs modèles
        |--------------------------------------------------------------------------
        */

        $bestBleu = $models
            ->whereNotNull('bleu_score')
            ->sortByDesc('bleu_score')
            ->first();

        $bestChrf = $models
            ->whereNotNull('chrf_score')
            ->sortByDesc('chrf_score')
            ->first();

        $bestTer = $models
            ->whereNotNull('ter_score')
            ->sortBy('ter_score')
            ->first();

        $bestValidationLoss = $models
            ->whereNotNull('validation_loss')
            ->sortBy('validation_loss')
            ->first();


        /*
        |--------------------------------------------------------------------------
        | Vérification de l'équité expérimentale
        |--------------------------------------------------------------------------
        */

        $datasetIds = $models
            ->pluck('dataset_version_id')
            ->filter()
            ->unique();

        $seeds = $models
            ->pluck('seed')
            ->filter(
                fn ($value) =>
                    $value !== null
            )
            ->unique();

        $epochs = $models
            ->pluck('epochs')
            ->filter(
                fn ($value) =>
                    $value !== null
            )
            ->unique();

        $batchSizes = $models
            ->pluck('batch_size')
            ->filter(
                fn ($value) =>
                    $value !== null
            )
            ->unique();


        /*
        |--------------------------------------------------------------------------
        | Conditions de comparaison
        |--------------------------------------------------------------------------
        */

        $fairness = [
            'same_dataset' =>
                $datasetIds->count() <= 1,

            'same_seed' =>
                $seeds->count() <= 1,

            'same_epochs' =>
                $epochs->count() <= 1,

            'same_batch_size' =>
                $batchSizes->count() <= 1,
        ];


        $fairness['is_fair'] = (
            $fairness['same_dataset']
            && $fairness['same_seed']
            && $fairness['same_epochs']
            && $fairness['same_batch_size']
        );


        /*
        |--------------------------------------------------------------------------
        | Maximums pour les barres graphiques
        |--------------------------------------------------------------------------
        */

        $maxBleu = max(
            1,
            (float) (
                $models
                    ->max('bleu_score')
                ?? 1
            )
        );

        $maxChrf = max(
            1,
            (float) (
                $models
                    ->max('chrf_score')
                ?? 1
            )
        );

        $maxTer = max(
            1,
            (float) (
                $models
                    ->max('ter_score')
                ?? 1
            )
        );


        return view(
            'models.comparison',
            compact(
                'models',
                'bestBleu',
                'bestChrf',
                'bestTer',
                'bestValidationLoss',
                'fairness',
                'maxBleu',
                'maxChrf',
                'maxTer'
            )
        );
    }
}