<?php

namespace App\Http\Controllers;

use App\Models\ApplicationSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Affichage des paramètres
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        $settings = [
            /*
            |--------------------------------------------------------------------------
            | Dataset
            |--------------------------------------------------------------------------
            */

            'dataset' => [
                'train_ratio' =>
                    (float) ApplicationSetting::getValue(
                        'dataset.train_ratio',
                        0.80
                    ),

                'validation_ratio' =>
                    (float) ApplicationSetting::getValue(
                        'dataset.validation_ratio',
                        0.10
                    ),

                'test_ratio' =>
                    (float) ApplicationSetting::getValue(
                        'dataset.test_ratio',
                        0.10
                    ),

                'seed' =>
                    (int) ApplicationSetting::getValue(
                        'dataset.seed',
                        2026
                    ),
            ],


            /*
            |--------------------------------------------------------------------------
            | Tokenizer
            |--------------------------------------------------------------------------
            */

            'tokenizer' => [
                'type' =>
                    ApplicationSetting::getValue(
                        'tokenizer.type',
                        'sentencepiece'
                    ),

                'source_vocab_size' =>
                    (int) ApplicationSetting::getValue(
                        'tokenizer.source_vocab_size',
                        2000
                    ),

                'target_vocab_size' =>
                    (int) ApplicationSetting::getValue(
                        'tokenizer.target_vocab_size',
                        2000
                    ),
            ],


            /*
            |--------------------------------------------------------------------------
            | Training
            |--------------------------------------------------------------------------
            */

            'training' => [
                'epochs' =>
                    (int) ApplicationSetting::getValue(
                        'training.epochs',
                        20
                    ),

                'batch_size' =>
                    (int) ApplicationSetting::getValue(
                        'training.batch_size',
                        32
                    ),

                'learning_rate' =>
                    (float) ApplicationSetting::getValue(
                        'training.learning_rate',
                        0.0001
                    ),

                'embedding_dim' =>
                    (int) ApplicationSetting::getValue(
                        'training.embedding_dim',
                        256
                    ),

                'hidden_dim' =>
                    (int) ApplicationSetting::getValue(
                        'training.hidden_dim',
                        1024
                    ),

                'num_layers' =>
                    (int) ApplicationSetting::getValue(
                        'training.num_layers',
                        2
                    ),

                'num_heads' =>
                    (int) ApplicationSetting::getValue(
                        'training.num_heads',
                        8
                    ),

                'dropout' =>
                    (float) ApplicationSetting::getValue(
                        'training.dropout',
                        0.1
                    ),
            ],


            /*
            |--------------------------------------------------------------------------
            | Inférence
            |--------------------------------------------------------------------------
            */

            'inference' => [
                'decoding' =>
                    ApplicationSetting::getValue(
                        'inference.decoding',
                        'beam'
                    ),

                'beam_size' =>
                    (int) ApplicationSetting::getValue(
                        'inference.beam_size',
                        5
                    ),

                'length_penalty' =>
                    (float) ApplicationSetting::getValue(
                        'inference.length_penalty',
                        0.8
                    ),

                'no_repeat_ngram_size' =>
                    (int) ApplicationSetting::getValue(
                        'inference.no_repeat_ngram_size',
                        3
                    ),

                'max_translation_length' =>
                    (int) ApplicationSetting::getValue(
                        'inference.max_translation_length',
                        80
                    ),
            ],
        ];


        return view(
            'settings.index',
            compact('settings')
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Mise à jour des paramètres
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request
    ): RedirectResponse {

        $validated = $request->validate([

            /*
            |--------------------------------------------------------------------------
            | Dataset
            |--------------------------------------------------------------------------
            */

            'train_ratio' => [
                'required',
                'numeric',
                'min:1',
                'max:98',
            ],

            'validation_ratio' => [
                'required',
                'numeric',
                'min:1',
                'max:98',
            ],

            'test_ratio' => [
                'required',
                'numeric',
                'min:1',
                'max:98',
            ],

            'seed' => [
                'required',
                'integer',
                'min:1',
                'max:999999999',
            ],


            /*
            |--------------------------------------------------------------------------
            | Tokenizer
            |--------------------------------------------------------------------------
            */

            'tokenizer_type' => [
                'required',
                'in:word,sentencepiece',
            ],

            'source_vocab_size' => [
                'required',
                'integer',
                'min:100',
                'max:100000',
            ],

            'target_vocab_size' => [
                'required',
                'integer',
                'min:100',
                'max:100000',
            ],


            /*
            |--------------------------------------------------------------------------
            | Training
            |--------------------------------------------------------------------------
            */

            'epochs' => [
                'required',
                'integer',
                'min:1',
                'max:1000',
            ],

            'batch_size' => [
                'required',
                'integer',
                'min:1',
                'max:4096',
            ],

            'learning_rate' => [
                'required',
                'numeric',
                'gt:0',
                'max:1',
            ],

            'embedding_dim' => [
                'required',
                'integer',
                'min:16',
                'max:8192',
            ],

            'hidden_dim' => [
                'required',
                'integer',
                'min:16',
                'max:32768',
            ],

            'num_layers' => [
                'required',
                'integer',
                'min:1',
                'max:48',
            ],

            'num_heads' => [
                'required',
                'integer',
                'min:1',
                'max:128',
            ],

            'dropout' => [
                'required',
                'numeric',
                'min:0',
                'max:0.95',
            ],


            /*
            |--------------------------------------------------------------------------
            | Inférence
            |--------------------------------------------------------------------------
            */

            'decoding' => [
                'required',
                'in:greedy,beam',
            ],

            'beam_size' => [
                'required',
                'integer',
                'min:1',
                'max:50',
            ],

            'length_penalty' => [
                'required',
                'numeric',
                'min:0',
                'max:10',
            ],

            'no_repeat_ngram_size' => [
                'required',
                'integer',
                'min:0',
                'max:20',
            ],

            'max_translation_length' => [
                'required',
                'integer',
                'min:1',
                'max:1000',
            ],
        ]);


        /*
        |--------------------------------------------------------------------------
        | Validation scientifique des ratios
        |--------------------------------------------------------------------------
        |
        | L'interface travaille en pourcentages :
        | 80 + 10 + 10 = 100.
        |
        */

        $ratioTotal =
            (float) $validated['train_ratio']
            + (float) $validated['validation_ratio']
            + (float) $validated['test_ratio'];


        if (
            abs(
                $ratioTotal - 100.0
            ) > 0.0001
        ) {

            throw ValidationException::withMessages([
                'train_ratio' =>
                    'La somme Train + Validation + Test doit être exactement égale à 100 %.',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Validation Transformer
        |--------------------------------------------------------------------------
        |
        | La dimension d'embedding doit être divisible par le nombre
        | de têtes d'attention.
        |
        */

        if (
            (int) $validated['embedding_dim']
            % (int) $validated['num_heads']
            !== 0
        ) {

            throw ValidationException::withMessages([
                'num_heads' =>
                    'Le nombre de têtes d’attention doit diviser exactement la dimension d’embedding.',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Conversion des ratios en valeurs décimales
        |--------------------------------------------------------------------------
        */

        $trainRatio =
            (float) $validated['train_ratio']
            / 100;

        $validationRatio =
            (float) $validated['validation_ratio']
            / 100;

        $testRatio =
            (float) $validated['test_ratio']
            / 100;


        /*
        |--------------------------------------------------------------------------
        | Enregistrement atomique
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use (
            $validated,
            $trainRatio,
            $validationRatio,
            $testRatio
        ) {

            /*
            |--------------------------------------------------------------------------
            | Dataset
            |--------------------------------------------------------------------------
            */

            ApplicationSetting::setValue(
                'dataset.train_ratio',
                $trainRatio,
                'float',
                'dataset',
                'Train',
                'Proportion utilisée pour l’entraînement.'
            );

            ApplicationSetting::setValue(
                'dataset.validation_ratio',
                $validationRatio,
                'float',
                'dataset',
                'Validation',
                'Proportion utilisée pour la validation.'
            );

            ApplicationSetting::setValue(
                'dataset.test_ratio',
                $testRatio,
                'float',
                'dataset',
                'Test',
                'Proportion utilisée pour l’évaluation finale.'
            );

            ApplicationSetting::setValue(
                'dataset.seed',
                $validated['seed'],
                'integer',
                'dataset',
                'Seed',
                'Graine pseudo-aléatoire assurant la reproductibilité.'
            );


            /*
            |--------------------------------------------------------------------------
            | Tokenizer
            |--------------------------------------------------------------------------
            */

            ApplicationSetting::setValue(
                'tokenizer.type',
                $validated['tokenizer_type'],
                'string',
                'tokenizer',
                'Tokenizer',
                'Méthode de tokenisation par défaut.'
            );

            ApplicationSetting::setValue(
                'tokenizer.source_vocab_size',
                $validated['source_vocab_size'],
                'integer',
                'tokenizer',
                'Vocabulaire source',
                'Taille du vocabulaire source.'
            );

            ApplicationSetting::setValue(
                'tokenizer.target_vocab_size',
                $validated['target_vocab_size'],
                'integer',
                'tokenizer',
                'Vocabulaire cible',
                'Taille du vocabulaire français.'
            );


            /*
            |--------------------------------------------------------------------------
            | Training
            |--------------------------------------------------------------------------
            */

            ApplicationSetting::setValue(
                'training.epochs',
                $validated['epochs'],
                'integer',
                'training',
                'Epochs',
                'Nombre de passages complets sur le dataset d’entraînement.'
            );

            ApplicationSetting::setValue(
                'training.batch_size',
                $validated['batch_size'],
                'integer',
                'training',
                'Batch size',
                'Nombre d’exemples traités avant une mise à jour des poids.'
            );

            ApplicationSetting::setValue(
                'training.learning_rate',
                $validated['learning_rate'],
                'float',
                'training',
                'Learning rate',
                'Taux d’apprentissage.'
            );

            ApplicationSetting::setValue(
                'training.embedding_dim',
                $validated['embedding_dim'],
                'integer',
                'training',
                'Embedding dimension'
            );

            ApplicationSetting::setValue(
                'training.hidden_dim',
                $validated['hidden_dim'],
                'integer',
                'training',
                'Hidden / FeedForward dimension'
            );

            ApplicationSetting::setValue(
                'training.num_layers',
                $validated['num_layers'],
                'integer',
                'training',
                'Nombre de couches'
            );

            ApplicationSetting::setValue(
                'training.num_heads',
                $validated['num_heads'],
                'integer',
                'training',
                'Attention heads'
            );

            ApplicationSetting::setValue(
                'training.dropout',
                $validated['dropout'],
                'float',
                'training',
                'Dropout'
            );


            /*
            |--------------------------------------------------------------------------
            | Inférence
            |--------------------------------------------------------------------------
            */

            ApplicationSetting::setValue(
                'inference.decoding',
                $validated['decoding'],
                'string',
                'inference',
                'Décodage'
            );

            ApplicationSetting::setValue(
                'inference.beam_size',
                $validated['beam_size'],
                'integer',
                'inference',
                'Beam size'
            );

            ApplicationSetting::setValue(
                'inference.length_penalty',
                $validated['length_penalty'],
                'float',
                'inference',
                'Length penalty'
            );

            ApplicationSetting::setValue(
                'inference.no_repeat_ngram_size',
                $validated['no_repeat_ngram_size'],
                'integer',
                'inference',
                'No-repeat n-gram'
            );

            ApplicationSetting::setValue(
                'inference.max_translation_length',
                $validated['max_translation_length'],
                'integer',
                'inference',
                'Longueur maximale'
            );
        });


        return redirect()
            ->route('settings.index')
            ->with(
                'success',
                'Les paramètres KÉLOU ont été enregistrés avec succès.'
            );
    }
}