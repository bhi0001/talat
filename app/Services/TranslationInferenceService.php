<?php

namespace App\Services;

use App\Models\TranslationModel;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class TranslationInferenceService
{
    /*
    |--------------------------------------------------------------------------
    | Traduction KÉLOU hybride
    |--------------------------------------------------------------------------
    |
    | Architecture :
    |
    | - mot isolé connu :
    |       lexique KÉLOU haute confiance
    |
    | - phrase ou mot absent du lexique :
    |       Transformer actif
    |
    */

    public function translate(
        string $text,
        string $decoding = 'beam',
        int $beamSize = 5,
        float $lengthPenalty = 0.8,
        int $noRepeatNgramSize = 3,
        int $maxLength = 80,
    ): array {

        /*
        |--------------------------------------------------------------------------
        | 1. Validation défensive
        |--------------------------------------------------------------------------
        */

        $text = trim(
            $text
        );


        if ($text === '') {

            throw new RuntimeException(
                'Le texte à traduire est vide.'
            );
        }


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

            throw new RuntimeException(
                'Stratégie de décodage invalide.'
            );
        }


        if ($beamSize < 1) {

            throw new RuntimeException(
                'Beam size invalide.'
            );
        }


        if ($lengthPenalty < 0) {

            throw new RuntimeException(
                'Length penalty invalide.'
            );
        }


        if ($noRepeatNgramSize < 0) {

            throw new RuntimeException(
                'No-repeat n-gram invalide.'
            );
        }


        if ($maxLength < 1) {

            throw new RuntimeException(
                'La longueur maximale de traduction '
                . 'doit être supérieure à zéro.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 2. Modèle Transformer actif
        |--------------------------------------------------------------------------
        |
        | Le modèle actif sert de fallback lorsque :
        |
        | - l'entrée contient plusieurs mots ;
        | - le mot isolé n'existe pas dans le lexique.
        |
        */

        $model = TranslationModel::query()
            ->where(
                'is_active',
                true
            )
            ->where(
                'status',
                'completed'
            )
            ->latest('id')
            ->first();


        if (! $model) {

            throw new RuntimeException(
                'Aucun modèle de traduction actif '
                . 'et terminé n’est disponible.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 3. Checkpoint du modèle actif
        |--------------------------------------------------------------------------
        */

        if (! $model->model_path) {

            throw new RuntimeException(
                'Le modèle actif ne possède '
                . 'aucun chemin de checkpoint.'
            );
        }


        $modelPath = $model->model_path;


        if (
            ! is_file(
                $modelPath
            )
        ) {

            throw new RuntimeException(
                'Le checkpoint du modèle actif '
                . 'est introuvable : '
                . $modelPath
            );
        }


        $modelDirectory = dirname(
            $modelPath
        );


        /*
        |--------------------------------------------------------------------------
        | 4. Interpréteur Python KÉLOU
        |--------------------------------------------------------------------------
        */

        $python = base_path(
            'training/.venv/bin/python'
        );


        if (
            ! is_file(
                $python
            )
        ) {

            throw new RuntimeException(
                'Interpréteur Python KÉLOU '
                . 'introuvable : '
                . $python
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 5. Moteur hybride
        |--------------------------------------------------------------------------
        */

        $hybridInference = base_path(
            'training/hybrid_inference.py'
        );


        if (
            ! is_file(
                $hybridInference
            )
        ) {

            throw new RuntimeException(
                'Moteur hybride KÉLOU '
                . 'introuvable : '
                . $hybridInference
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 6. Lexique haute confiance
        |--------------------------------------------------------------------------
        */

        $lexiconPath = base_path(
            'training/output/'
            . 'kelou_lexicon/'
            . 'lexicon_high_confidence.csv'
        );


        if (
            ! is_file(
                $lexiconPath
            )
        ) {

            throw new RuntimeException(
                'Lexique haute confiance KÉLOU '
                . 'introuvable : '
                . $lexiconPath
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 7. Construction de la commande Python
        |--------------------------------------------------------------------------
        */

        $command = [
            $python,

            '-m',
            'training.hybrid_inference',

            '--text',
            $text,

            '--model-dir',
            $modelDirectory,

            '--model-id',
            (string) $model->id,

            '--device',
            'cpu',

            '--max-length',
            (string) $maxLength,

            '--decoding',
            $decoding,

            '--json-only',
        ];


        /*
        |--------------------------------------------------------------------------
        | 8. Paramètres Beam Search
        |--------------------------------------------------------------------------
        */

        if (
            $decoding === 'beam'
        ) {

            $command[] =
                '--beam-size';

            $command[] =
                (string) $beamSize;


            $command[] =
                '--length-penalty';

            $command[] =
                (string) $lengthPenalty;


            $command[] =
                '--no-repeat-ngram-size';

            $command[] =
                (string) $noRepeatNgramSize;
        }


        /*
        |--------------------------------------------------------------------------
        | 9. Exécution du moteur Python
        |--------------------------------------------------------------------------
        */

        $result = Process::path(
            base_path()
        )
            ->timeout(120)
            ->run(
                $command
            );


        /*
        |--------------------------------------------------------------------------
        | 10. Lecture stdout / stderr
        |--------------------------------------------------------------------------
        */

        $output = trim(
            $result->output()
        );


        $errorOutput = trim(
            $result->errorOutput()
        );


        /*
        |--------------------------------------------------------------------------
        | 11. Tentative de décodage JSON
        |--------------------------------------------------------------------------
        |
        | hybrid_inference.py retourne également un JSON structuré
        | lorsqu'une erreur métier survient.
        |
        */

        $data = null;


        if ($output !== '') {

            $decoded = json_decode(
                $output,
                true
            );


            if (
                json_last_error()
                === JSON_ERROR_NONE
                && is_array(
                    $decoded
                )
            ) {

                $data = $decoded;
            }
        }


        /*
        |--------------------------------------------------------------------------
        | 12. Erreur du processus Python
        |--------------------------------------------------------------------------
        */

        if (
            $result->failed()
        ) {

            /*
             * Si Python a retourné notre JSON d'erreur,
             * on récupère directement son message.
             */

            if (
                is_array(
                    $data
                )
                && isset(
                    $data['error']
                )
            ) {

                throw new RuntimeException(
                    (string)
                    $data['error']
                );
            }


            throw new RuntimeException(
                'Le moteur hybride KÉLOU a échoué : '
                . (
                    $errorOutput !== ''
                        ? $errorOutput
                        : (
                            $output !== ''
                                ? $output
                                : 'Erreur inconnue.'
                        )
                )
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 13. Vérification de la sortie
        |--------------------------------------------------------------------------
        */

        if ($output === '') {

            throw new RuntimeException(
                'Le moteur hybride KÉLOU '
                . 'n’a retourné aucune donnée.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 14. Validation du JSON
        |--------------------------------------------------------------------------
        */

        if (
            ! is_array(
                $data
            )
        ) {

            throw new RuntimeException(
                'La réponse du moteur hybride KÉLOU '
                . 'n’est pas un JSON valide : '
                . json_last_error_msg()
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 15. Validation du statut Python
        |--------------------------------------------------------------------------
        */

        if (
            ! (
                $data['success']
                ?? false
            )
        ) {

            throw new RuntimeException(
                $data['error']
                ?? 'Le moteur hybride KÉLOU '
                . 'a retourné une erreur inconnue.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 16. Validation de la traduction
        |--------------------------------------------------------------------------
        */

        if (
            ! array_key_exists(
                'translation',
                $data
            )
        ) {

            throw new RuntimeException(
                'Le moteur KÉLOU '
                . 'n’a retourné aucune traduction.'
            );
        }


        $translation = trim(
            (string)
            $data['translation']
        );


        if ($translation === '') {

            throw new RuntimeException(
                'Le moteur KÉLOU a retourné '
                . 'une traduction vide.'
            );
        }


        $data['translation'] =
            $translation;


        /*
        |--------------------------------------------------------------------------
        | 17. Validation du moteur utilisé
        |--------------------------------------------------------------------------
        */

        $engine =
            $data['engine']
            ?? null;


        if (
            ! in_array(
                $engine,
                [
                    'lexicon',
                    'transformer',
                ],
                true
            )
        ) {

            throw new RuntimeException(
                'Moteur KÉLOU inconnu : '
                . (
                    $engine
                    ?? 'null'
                )
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 18. Informations générales du modèle actif
        |--------------------------------------------------------------------------
        |
        | Même lorsqu'une traduction vient du lexique,
        | ces champs indiquent le Transformer actuellement
        | disponible comme moteur de fallback.
        |
        */

        $data[
            'active_model_id'
        ] = $model->id;


        $data[
            'active_model_name'
        ] = $model->name;


        /*
        |--------------------------------------------------------------------------
        | 19. Cas Transformer
        |--------------------------------------------------------------------------
        */

        if (
            $engine === 'transformer'
        ) {

            /*
             * On impose ici les informations Laravel afin que
             * l'historique référence toujours exactement
             * le modèle réellement sélectionné.
             */

            $data[
                'model_id'
            ] = $model->id;


            $data[
                'model_name'
            ] = $model->name;


            $data[
                'model_path'
            ] =
                $data[
                    'model_path'
                ]
                ?? $modelPath;


            /*
             * Snapshot du décodage effectivement demandé.
             */

            $data[
                'decoding'
            ] =
                $data[
                    'decoding'
                ]
                ?? $decoding;


            $data[
                'beam_size'
            ] =
                $data[
                    'beam_size'
                ]
                ?? (
                    $decoding === 'beam'
                        ? $beamSize
                        : null
                );


            $data[
                'length_penalty'
            ] =
                $data[
                    'length_penalty'
                ]
                ?? (
                    $decoding === 'beam'
                        ? $lengthPenalty
                        : null
                );


            $data[
                'no_repeat_ngram_size'
            ] =
                $data[
                    'no_repeat_ngram_size'
                ]
                ?? (
                    $decoding === 'beam'
                        ? $noRepeatNgramSize
                        : null
                );


            $data[
                'max_translation_length'
            ] =
                $data[
                    'max_translation_length'
                ]
                ?? $maxLength;


            $data[
                'engine_label'
            ] =
                'Transformer KÉLOU';
        }


        /*
        |--------------------------------------------------------------------------
        | 20. Cas lexique
        |--------------------------------------------------------------------------
        */

        if (
            $engine === 'lexicon'
        ) {

            /*
             * Le Transformer n'a pas été exécuté.
             *
             * model_id reste donc null pour ne pas attribuer
             * artificiellement cette traduction au modèle neuronal.
             */

            $data[
                'model_id'
            ] = null;


            $data[
                'model_name'
            ] = null;


            $data[
                'decoding'
            ] = null;


            $data[
                'beam_size'
            ] = null;


            $data[
                'length_penalty'
            ] = null;


            $data[
                'no_repeat_ngram_size'
            ] = null;


            $data[
                'max_translation_length'
            ] = null;


            $data[
                'device'
            ] = null;


            $data[
                'generated_token_count'
            ] = null;


            $data[
                'engine_label'
            ] =
                'Lexique KÉLOU haute confiance';


            $data[
                'lexicon_path'
            ] =
                $data[
                    'lexicon_path'
                ]
                ?? $lexiconPath;
        }


        /*
        |--------------------------------------------------------------------------
        | 21. Informations communes
        |--------------------------------------------------------------------------
        */

        $data[
            'source'
        ] =
            $data[
                'source'
            ]
            ?? $text;


        /*
        |--------------------------------------------------------------------------
        | 22. Retour final
        |--------------------------------------------------------------------------
        */

        return $data;
    }
}