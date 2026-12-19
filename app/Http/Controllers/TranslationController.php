<?php

namespace App\Http\Controllers;

use App\Models\ApplicationSetting;
use App\Models\TranslationHistory;
use App\Services\TranslationInferenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class TranslationController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Interface de traduction
    |--------------------------------------------------------------------------
    */

    public function index(
        Request $request
    ): View {

        $defaults =
            $this->inferenceDefaults();

        return view(
            'translate.index',
            [
                'recentTranslations' =>
                    $this->recentTranslations(
                        $request
                    ),

                'selectedDecoding' =>
                    $defaults[
                        'decoding'
                    ],

                'beamSize' =>
                    $defaults[
                        'beam_size'
                    ],

                'lengthPenalty' =>
                    $defaults[
                        'length_penalty'
                    ],

                'noRepeatNgramSize' =>
                    $defaults[
                        'no_repeat_ngram_size'
                    ],

                'maxTranslationLength' =>
                    $defaults[
                        'max_translation_length'
                    ],
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Exécution d'une traduction
    |--------------------------------------------------------------------------
    */

    public function translate(
        Request $request,
        TranslationInferenceService $service
    ): View {

        /*
        |--------------------------------------------------------------------------
        | Paramètres globaux actuels
        |--------------------------------------------------------------------------
        */

        $defaults =
            $this->inferenceDefaults();


        /*
        |--------------------------------------------------------------------------
        | Journal : réception
        |--------------------------------------------------------------------------
        */

        Log::info(
            'KÉLOU STEP 1 - POST RECEIVED',
            [
                'user_id' =>
                    $request->user()?->id,

                'text' =>
                    $request->input(
                        'text'
                    ),

                'decoding' =>
                    $request->input(
                        'decoding'
                    ),

                'beam_size' =>
                    $request->input(
                        'beam_size'
                    ),

                'length_penalty' =>
                    $request->input(
                        'length_penalty'
                    ),

                'no_repeat_ngram_size' =>
                    $request->input(
                        'no_repeat_ngram_size'
                    ),

                'max_translation_length' =>
                    $defaults[
                        'max_translation_length'
                    ],
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | Validation des paramètres soumis
        |--------------------------------------------------------------------------
        */

        $validated =
            $request->validate([
                'text' => [
                    'required',
                    'string',
                    'max:2000',
                ],

                'decoding' => [
                    'nullable',
                    'in:greedy,beam',
                ],

                'beam_size' => [
                    'nullable',
                    'integer',
                    'min:1',
                    'max:50',
                ],

                'length_penalty' => [
                    'nullable',
                    'numeric',
                    'min:0',
                    'max:10',
                ],

                'no_repeat_ngram_size' => [
                    'nullable',
                    'integer',
                    'min:0',
                    'max:20',
                ],
            ]);


        Log::info(
            'KÉLOU STEP 2 - VALIDATION OK'
        );


        /*
        |--------------------------------------------------------------------------
        | Résolution des paramètres
        |--------------------------------------------------------------------------
        |
        | Priorité :
        |
        | 1. valeur envoyée par le formulaire ;
        | 2. paramètre global enregistré dans /settings.
        |
        */

        $decoding = (
            $validated[
                'decoding'
            ]
            ?? $defaults[
                'decoding'
            ]
        );


        $beamSize = (int) (
            $validated[
                'beam_size'
            ]
            ?? $defaults[
                'beam_size'
            ]
        );


        $lengthPenalty = (float) (
            $validated[
                'length_penalty'
            ]
            ?? $defaults[
                'length_penalty'
            ]
        );


        $noRepeatNgramSize = (int) (
            $validated[
                'no_repeat_ngram_size'
            ]
            ?? $defaults[
                'no_repeat_ngram_size'
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | Longueur maximale
        |--------------------------------------------------------------------------
        */

        $maxTranslationLength = (int)
            $defaults[
                'max_translation_length'
            ];


        try {

            /*
            |--------------------------------------------------------------------------
            | Appel du moteur KÉLOU
            |--------------------------------------------------------------------------
            */

            Log::info(
                'KÉLOU STEP 3 - CALLING PYTHON',
                [
                    'decoding' =>
                        $decoding,

                    'beam_size' =>
                        $beamSize,

                    'length_penalty' =>
                        $lengthPenalty,

                    'no_repeat_ngram_size' =>
                        $noRepeatNgramSize,

                    'max_translation_length' =>
                        $maxTranslationLength,
                ]
            );


            $result =
                $service->translate(
                    text:
                        $validated[
                            'text'
                        ],

                    decoding:
                        $decoding,

                    beamSize:
                        $beamSize,

                    lengthPenalty:
                        $lengthPenalty,

                    noRepeatNgramSize:
                        $noRepeatNgramSize,

                    maxLength:
                        $maxTranslationLength,
                );


            /*
            |--------------------------------------------------------------------------
            | Informations sur le moteur réellement utilisé
            |--------------------------------------------------------------------------
            */

            $engine =
                $result[
                    'engine'
                ]
                ?? 'transformer';


            $engineLabel =
                $result[
                    'engine_label'
                ]
                ?? (
                    $engine === 'lexicon'
                        ? 'Lexique KÉLOU haute confiance'
                        : 'Transformer KÉLOU'
                );


            /*
            |--------------------------------------------------------------------------
            | Résultat moteur Python
            |--------------------------------------------------------------------------
            */

            Log::info(
                'KÉLOU STEP 4 - PYTHON OK',
                [
                    'translation' =>
                        $result[
                            'translation'
                        ]
                        ?? null,

                    'engine' =>
                        $engine,

                    'engine_label' =>
                        $engineLabel,

                    'model_id' =>
                        $result[
                            'model_id'
                        ]
                        ?? null,

                    'active_model_id' =>
                        $result[
                            'active_model_id'
                        ]
                        ?? null,

                    'model_name' =>
                        $result[
                            'model_name'
                        ]
                        ?? null,

                    'active_model_name' =>
                        $result[
                            'active_model_name'
                        ]
                        ?? null,

                    'tokenizer' =>
                        $result[
                            'tokenizer'
                        ]
                        ?? null,

                    'decoding' =>
                        $result[
                            'decoding'
                        ]
                        ?? null,

                    'max_translation_length' =>
                        $result[
                            'max_translation_length'
                        ]
                        ?? null,
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | Modèle à rattacher à l'historique
            |--------------------------------------------------------------------------
            |
            | Transformer :
            |     model_id
            |
            | Lexique :
            |     active_model_id
            |
            | Cela permet de savoir quel modèle neuronal était actif
            | au moment de la traduction lexicale, sans prétendre
            | qu'il a produit la traduction.
            |
            */

            $historyModelId =
                $result[
                    'model_id'
                ]
                ?? $result[
                    'active_model_id'
                ]
                ?? null;


            /*
            |--------------------------------------------------------------------------
            | Architecture
            |--------------------------------------------------------------------------
            */

            $historyArchitecture =
                $result[
                    'architecture'
                ]
                ?? (
                    $engine === 'lexicon'
                        ? 'hybrid_lexicon'
                        : 'transformer'
                );


            /*
            |--------------------------------------------------------------------------
            | Tokenizer
            |--------------------------------------------------------------------------
            */

            $historyTokenizer =
                $result[
                    'tokenizer'
                ]
                ?? (
                    $engine === 'lexicon'
                        ? 'lexicon'
                        : 'sentencepiece'
                );


            /*
            |--------------------------------------------------------------------------
            | Décodage réellement utilisé
            |--------------------------------------------------------------------------
            */

            $historyDecoding =
                $engine === 'lexicon'
                    ? null
                    : (
                        $result[
                            'decoding'
                        ]
                        ?? $decoding
                    );


            $historyBeamSize =
                $engine === 'lexicon'
                    ? null
                    : (
                        $result[
                            'beam_size'
                        ]
                        ?? (
                            $decoding === 'beam'
                                ? $beamSize
                                : null
                        )
                    );


            /*
            |--------------------------------------------------------------------------
            | Historique
            |--------------------------------------------------------------------------
            */

            $history =
                TranslationHistory::create([
                    'user_id' =>
                        $request
                            ->user()
                            ?->id,

                    'translation_model_id' =>
                        $historyModelId,

                    'source_text' =>
                        $validated[
                            'text'
                        ],

                    'translated_text' =>
                        $result[
                            'translation'
                        ]
                        ?? '',

                    'architecture' =>
                        $historyArchitecture,

                    'tokenizer' =>
                        $historyTokenizer,

                    'decoding' =>
                        $historyDecoding,

                    'beam_size' =>
                        $historyBeamSize,

                    'inference_duration_seconds' =>
                        $result[
                            'inference_duration_seconds'
                        ]
                        ?? null,

                    'unknown_token_count' =>
                        $result[
                            'unknown_token_count'
                        ]
                        ?? 0,


                    /*
                    |--------------------------------------------------------------------------
                    | Snapshot complet
                    |--------------------------------------------------------------------------
                    */

                    'metadata' => [

                        /*
                         * Moteur hybride
                         */

                        'engine' =>
                            $engine,

                        'engine_label' =>
                            $engineLabel,


                        /*
                         * Modèle actif
                         */

                        'active_model_id' =>
                            $result[
                                'active_model_id'
                            ]
                            ?? null,

                        'active_model_name' =>
                            $result[
                                'active_model_name'
                            ]
                            ?? null,


                        /*
                         * Modèle réellement exécuté
                         */

                        'model_id' =>
                            $result[
                                'model_id'
                            ]
                            ?? null,

                        'model_name' =>
                            $result[
                                'model_name'
                            ]
                            ?? null,

                        'model_path' =>
                            $result[
                                'model_path'
                            ]
                            ?? null,


                        /*
                         * Lexique
                         */

                        'lexicon_path' =>
                            $result[
                                'lexicon_path'
                            ]
                            ?? null,


                        /*
                         * Paramètres de décodage
                         */

                        'decoding' =>
                            $historyDecoding,

                        'beam_size' =>
                            $historyBeamSize,

                        'length_penalty' =>
                            $engine === 'lexicon'
                                ? null
                                : (
                                    $result[
                                        'length_penalty'
                                    ]
                                    ?? $lengthPenalty
                                ),

                        'no_repeat_ngram_size' =>
                            $engine === 'lexicon'
                                ? null
                                : (
                                    $result[
                                        'no_repeat_ngram_size'
                                    ]
                                    ?? $noRepeatNgramSize
                                ),

                        'max_translation_length' =>
                            $engine === 'lexicon'
                                ? null
                                : (
                                    $result[
                                        'max_translation_length'
                                    ]
                                    ?? $maxTranslationLength
                                ),


                        /*
                         * Checkpoint
                         */

                        'checkpoint_epoch' =>
                            $result[
                                'checkpoint_epoch'
                            ]
                            ?? null,

                        'checkpoint_validation_loss' =>
                            $result[
                                'checkpoint_validation_loss'
                            ]
                            ?? null,


                        /*
                         * Vocabulaires
                         */

                        'source_vocab_size' =>
                            $result[
                                'source_vocab_size'
                            ]
                            ?? null,

                        'target_vocab_size' =>
                            $result[
                                'target_vocab_size'
                            ]
                            ?? null,


                        /*
                         * Tokenisation
                         */

                        'source_pieces' =>
                            $result[
                                'source_pieces'
                            ]
                            ?? [],

                        'generated_token_count' =>
                            $result[
                                'generated_token_count'
                            ]
                            ?? null,


                        /*
                         * Environnement
                         */

                        'device' =>
                            $result[
                                'device'
                            ]
                            ?? null,
                    ],
                ]);


            /*
            |--------------------------------------------------------------------------
            | Historique sauvegardé
            |--------------------------------------------------------------------------
            */

            Log::info(
                'KÉLOU STEP 5 - HISTORY CREATED',
                [
                    'history_id' =>
                        $history->id,

                    'translation_model_id' =>
                        $history
                            ->translation_model_id,

                    'engine' =>
                        $engine,

                    'architecture' =>
                        $history
                            ->architecture,

                    'tokenizer' =>
                        $history
                            ->tokenizer,

                    'user_id' =>
                        $history
                            ->user_id,
                ]
            );


            /*
            |--------------------------------------------------------------------------
            | Retour interface
            |--------------------------------------------------------------------------
            */

            return view(
                'translate.index',
                [
                    'sourceText' =>
                        $validated[
                            'text'
                        ],

                    'result' =>
                        $result,

                    'translationHistory' =>
                        $history,

                    'selectedDecoding' =>
                        $decoding,

                    'beamSize' =>
                        $beamSize,

                    'lengthPenalty' =>
                        $lengthPenalty,

                    'noRepeatNgramSize' =>
                        $noRepeatNgramSize,

                    'maxTranslationLength' =>
                        $maxTranslationLength,

                    'recentTranslations' =>
                        $this
                            ->recentTranslations(
                                $request
                            ),
                ]
            );

        } catch (\Throwable $e) {

            /*
            |--------------------------------------------------------------------------
            | Journal erreur
            |--------------------------------------------------------------------------
            */

            Log::error(
                'KÉLOU TRANSLATION FAILED',
                [
                    'message' =>
                        $e->getMessage(),

                    'class' =>
                        get_class(
                            $e
                        ),

                    'file' =>
                        $e->getFile(),

                    'line' =>
                        $e->getLine(),

                    'user_id' =>
                        $request
                            ->user()
                            ?->id,

                    'text' =>
                        $validated[
                            'text'
                        ]
                        ?? null,
                ]
            );


            report(
                $e
            );


            return view(
                'translate.index',
                [
                    'sourceText' =>
                        $validated[
                            'text'
                        ]
                        ?? $request
                            ->input(
                                'text'
                            ),

                    'error' =>
                        $e->getMessage(),

                    'selectedDecoding' =>
                        $decoding,

                    'beamSize' =>
                        $beamSize,

                    'lengthPenalty' =>
                        $lengthPenalty,

                    'noRepeatNgramSize' =>
                        $noRepeatNgramSize,

                    'maxTranslationLength' =>
                        $maxTranslationLength,

                    'recentTranslations' =>
                        $this
                            ->recentTranslations(
                                $request
                            ),
                ]
            );
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Paramètres d'inférence globaux
    |--------------------------------------------------------------------------
    */

    private function inferenceDefaults(): array
    {
        $decoding =
            (string)
            ApplicationSetting::getValue(
                'inference.decoding',
                'beam'
            );


        if (
            ! in_array(
                $decoding,
                [
                    'greedy',
                    'beam',
                ],
                true
            )
        ) {

            $decoding =
                'beam';
        }


        return [
            'decoding' =>
                $decoding,

            'beam_size' =>
                max(
                    1,
                    (int)
                    ApplicationSetting::getValue(
                        'inference.beam_size',
                        5
                    )
                ),

            'length_penalty' =>
                max(
                    0.0,
                    (float)
                    ApplicationSetting::getValue(
                        'inference.length_penalty',
                        0.8
                    )
                ),

            'no_repeat_ngram_size' =>
                max(
                    0,
                    (int)
                    ApplicationSetting::getValue(
                        'inference.no_repeat_ngram_size',
                        3
                    )
                ),

            'max_translation_length' =>
                max(
                    1,
                    (int)
                    ApplicationSetting::getValue(
                        'inference.max_translation_length',
                        80
                    )
                ),
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Historique récent
    |--------------------------------------------------------------------------
    */

    private function recentTranslations(
        Request $request
    ) {

        $userId =
            $request
                ->user()
                ?->id;


        if (! $userId) {

            return collect();
        }


        return TranslationHistory::query()
            ->with([
                'translationModel:id,name',
            ])
            ->where(
                'user_id',
                $userId
            )
            ->latest()
            ->limit(10)
            ->get();
    }
}