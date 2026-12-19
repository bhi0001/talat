<?php

namespace App\Jobs;

use App\Models\TranslationModel;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;

class TrainTranslationModelJob implements ShouldQueue
{
    use Queueable;

    /**
     * Durée maximale du Job Laravel.
     *
     * 28800 secondes = 8 heures.
     */
    public int $timeout = 28800;

    /**
     * Une seule tentative automatique.
     *
     * Cela évite de relancer accidentellement
     * un entraînement ML long et coûteux.
     */
    public int $tries = 1;


    public function __construct(
        public int $translationModelId
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | Exécution principale
    |--------------------------------------------------------------------------
    */

    public function handle(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Chargement de l'expérience
        |--------------------------------------------------------------------------
        */

        $model = TranslationModel::query()
            ->with([
                'datasetVersion',
                'experimentalCampaign',
            ])
            ->findOrFail(
                $this->translationModelId
            );


        /*
        |--------------------------------------------------------------------------
        | 2. Vérification du dataset
        |--------------------------------------------------------------------------
        */

        if (! $model->datasetVersion) {
            throw new RuntimeException(
                'Le modèle ne possède aucun dataset associé.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 3. Vérification de l'architecture
        |--------------------------------------------------------------------------
        */

        $supportedArchitectures = [
            'seq2seq_lstm',
            'seq2seq_attention',
            'transformer',
        ];


        if (
            ! in_array(
                $model->architecture,
                $supportedArchitectures,
                true
            )
        ) {
            throw new RuntimeException(
                'Architecture KÉLOU non supportée : '
                . $model->architecture
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 4. Snapshot scientifique de l'expérience
        |--------------------------------------------------------------------------
        |
        | IMPORTANT :
        |
        | On utilise ici les paramètres enregistrés dans le modèle.
        | On ne relit PAS ApplicationSetting.
        |
        | Ainsi, modifier /settings après la création de l'expérience
        | ne change jamais rétroactivement cette expérience.
        |
        */

        $hyperparameters = is_array(
            $model->hyperparameters
        )
            ? $model->hyperparameters
            : [];


        $epochs = (int) (
            $model->epochs
            ?? 20
        );

        $batchSize = (int) (
            $model->batch_size
            ?? 32
        );

        $learningRate = (float) (
            $model->learning_rate
            ?? 0.0001
        );

        $embeddingDim = (int) (
            $model->embedding_dim
            ?? 256
        );

        $hiddenDim = (int) (
            $model->hidden_dim
            ?? 1024
        );

        $numLayers = (int) (
            $model->num_layers
            ?? 2
        );

        $numHeads = (int) (
            $model->num_heads
            ?? 8
        );

        $dropout = (float) (
            $model->dropout
            ?? 0.10
        );

        $seed = (int) (
            $model->seed
            ?? $model->datasetVersion?->seed
            ?? 2026
        );


        /*
        |--------------------------------------------------------------------------
        | 5. Tokenizer figé dans l'expérience
        |--------------------------------------------------------------------------
        |
        | La configuration scientifique utilisée lors de la création du modèle
        | est enregistrée dans :
        |
        | hyperparameters.settings_snapshot.tokenizer
        |
        | On privilégie ce snapshot afin de garantir la reproductibilité de
        | l'expérience. Les anciennes clés de premier niveau restent prises
        | en charge pour assurer la compatibilité avec les modèles historiques.
        |
        */

        $settingsSnapshot =
            isset(
                $hyperparameters[
                    'settings_snapshot'
                ]
            )
            && is_array(
                $hyperparameters[
                    'settings_snapshot'
                ]
            )
                ? $hyperparameters[
                    'settings_snapshot'
                ]
                : [];


        $tokenizer = strtolower(
            trim(
                (string) (
                    data_get(
                        $settingsSnapshot,
                        'tokenizer.type'
                    )
                    ?? $hyperparameters[
                        'tokenizer'
                    ]
                    ?? $hyperparameters[
                        'tokenizer_type'
                    ]
                    ?? 'word'
                )
            )
        );


        if (
            ! in_array(
                $tokenizer,
                [
                    'word',
                    'sentencepiece',
                ],
                true
            )
        ) {
            throw new RuntimeException(
                'Tokenizer KÉLOU non supporté : '
                . $tokenizer
            );
        }


        $sourceVocabSize =
            data_get(
                $settingsSnapshot,
                'tokenizer.source_vocab_size'
            )
            ?? $hyperparameters[
                'source_vocab_size'
            ]
            ?? null;


        $sourceVocabSize =
            $sourceVocabSize !== null
                ? (int) $sourceVocabSize
                : null;


        $targetVocabSize =
            data_get(
                $settingsSnapshot,
                'tokenizer.target_vocab_size'
            )
            ?? $hyperparameters[
                'target_vocab_size'
            ]
            ?? null;


        $targetVocabSize =
            $targetVocabSize !== null
                ? (int) $targetVocabSize
                : null;


        /*
        |--------------------------------------------------------------------------
        | 6. Vérification des hyperparamètres
        |--------------------------------------------------------------------------
        */

        if ($epochs < 1) {
            throw new RuntimeException(
                'Le nombre d’epochs doit être supérieur à zéro.'
            );
        }


        if ($batchSize < 1) {
            throw new RuntimeException(
                'La taille du batch doit être supérieure à zéro.'
            );
        }


        if ($learningRate <= 0) {
            throw new RuntimeException(
                'Le learning rate doit être supérieur à zéro.'
            );
        }


        if ($embeddingDim < 1) {
            throw new RuntimeException(
                'La dimension d’embedding doit être supérieure à zéro.'
            );
        }


        if ($hiddenDim < 1) {
            throw new RuntimeException(
                'La dimension hidden/feed-forward doit être supérieure à zéro.'
            );
        }


        if ($numLayers < 1) {
            throw new RuntimeException(
                'Le nombre de couches doit être supérieur à zéro.'
            );
        }


        if (
            $dropout < 0
            || $dropout >= 1
        ) {
            throw new RuntimeException(
                'Le dropout doit être compris entre 0 inclus et 1 exclu.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 7. Vérifications spécifiques au Transformer
        |--------------------------------------------------------------------------
        */

        if (
            $model->architecture === 'transformer'
            && $numHeads < 1
        ) {
            throw new RuntimeException(
                'Le Transformer nécessite un nombre de têtes d’attention valide.'
            );
        }


        if (
            $model->architecture === 'transformer'
            && (
                $embeddingDim
                % $numHeads
                !== 0
            )
        ) {
            throw new RuntimeException(
                'Pour le Transformer, embedding_dim '
                . 'doit être divisible par num_heads.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 8. Passage du modèle au statut training
        |--------------------------------------------------------------------------
        */

        $model->update([
            'status' => 'training',
        ]);


        /*
        |--------------------------------------------------------------------------
        | 9. Synchronisation de la campagne
        |--------------------------------------------------------------------------
        */

        if (
            $model->experimental_campaign_id
        ) {
            $model
                ->experimentalCampaign()
                ->update([
                    'status' => 'running',
                ]);
        }


        /*
        |--------------------------------------------------------------------------
        | 10. Interpréteur Python
        |--------------------------------------------------------------------------
        */

        $python = base_path(
            'training/.venv/bin/python'
        );


        if (! is_file($python)) {
            throw new RuntimeException(
                'Interpréteur Python KÉLOU introuvable : '
                . $python
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 11. Répertoire de sortie
        |--------------------------------------------------------------------------
        */

        $outputDirectory = base_path(
            'training/output/model_'
            . $model->id
        );


        /*
        |--------------------------------------------------------------------------
        | 12. Construction de la commande Python
        |--------------------------------------------------------------------------
        */

        $command = [
            $python,

            '-m',
            'training.train',

            '--architecture',
            (string) $model->architecture,

            '--dataset-version-id',
            (string) $model->dataset_version_id,

            '--epochs',
            (string) $epochs,

            '--batch-size',
            (string) $batchSize,

            '--learning-rate',
            (string) $learningRate,

            '--embedding-dim',
            (string) $embeddingDim,

            '--hidden-dim',
            (string) $hiddenDim,

            '--num-layers',
            (string) $numLayers,

            '--num-heads',
            (string) $numHeads,

            '--dropout',
            (string) $dropout,

            '--seed',
            (string) $seed,

            '--tokenizer',
            $tokenizer,

            '--output-dir',
            $outputDirectory,
        ];


        /*
        |--------------------------------------------------------------------------
        | 13. Configuration SentencePiece
        |--------------------------------------------------------------------------
        */

        $sourceTokenizerModel = null;
        $targetTokenizerModel = null;


        if (
            $tokenizer
            === 'sentencepiece'
        ) {

            [
                $sourceTokenizerModel,
                $targetTokenizerModel,
            ] = $this->resolveSentencePieceModels(
                $model,
                $hyperparameters
            );


            $command[] =
                '--source-tokenizer-model';

            $command[] =
                $sourceTokenizerModel;


            $command[] =
                '--target-tokenizer-model';

            $command[] =
                $targetTokenizerModel;
        }


        /*
        |--------------------------------------------------------------------------
        | 14. Journalisation du démarrage
        |--------------------------------------------------------------------------
        */

        Log::info(
            'KÉLOU training started',
            [
                'translation_model_id' =>
                    $model->id,

                'experimental_campaign_id' =>
                    $model->experimental_campaign_id,

                'dataset_version_id' =>
                    $model->dataset_version_id,

                'dataset_name' =>
                    $model->datasetVersion?->name,

                'architecture' =>
                    $model->architecture,

                'framework' =>
                    $model->framework,

                'epochs' =>
                    $epochs,

                'batch_size' =>
                    $batchSize,

                'learning_rate' =>
                    $learningRate,

                'embedding_dim' =>
                    $embeddingDim,

                'hidden_dim' =>
                    $hiddenDim,

                'num_layers' =>
                    $numLayers,

                'num_heads' =>
                    $numHeads,

                'dropout' =>
                    $dropout,

                'seed' =>
                    $seed,

                'tokenizer' =>
                    $tokenizer,

                'source_vocab_size' =>
                    $sourceVocabSize,

                'target_vocab_size' =>
                    $targetVocabSize,

                'source_tokenizer_model' =>
                    $sourceTokenizerModel,

                'target_tokenizer_model' =>
                    $targetTokenizerModel,

                'output_directory' =>
                    $outputDirectory,
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | 15. Lancement du processus Python
        |--------------------------------------------------------------------------
        */

        $result = Process::path(
            base_path()
        )
            ->timeout(
                $this->timeout
            )
            ->run(
                $command
            );


        /*
        |--------------------------------------------------------------------------
        | 16. Gestion des erreurs Python
        |--------------------------------------------------------------------------
        */

        if ($result->failed()) {

            Log::error(
                'KÉLOU training failed',
                [
                    'translation_model_id' =>
                        $model->id,

                    'experimental_campaign_id' =>
                        $model->experimental_campaign_id,

                    'architecture' =>
                        $model->architecture,

                    'tokenizer' =>
                        $tokenizer,

                    'exit_code' =>
                        $result->exitCode(),

                    'stdout' =>
                        $result->output(),

                    'stderr' =>
                        $result->errorOutput(),
                ]
            );


            $model->update([
                'status' => 'failed',
            ]);


            $this->refreshCampaignStatus(
                $model
            );


            throw new RuntimeException(
                'Le processus Python d’entraînement a échoué.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 17. Récupération de la sortie Python
        |--------------------------------------------------------------------------
        */

        $output =
            $result->output();


        /*
        |--------------------------------------------------------------------------
        | 18. Extraction des métriques
        |--------------------------------------------------------------------------
        */

        $metrics =
            $this->extractMetrics(
                $output
            );


        /*
        |--------------------------------------------------------------------------
        | 19. Vérification TALAT_RESULT_JSON
        |--------------------------------------------------------------------------
        */

        if (! $metrics) {

            $model->update([
                'status' => 'failed',
            ]);


            $this->refreshCampaignStatus(
                $model
            );


            Log::error(
                'TALAT_RESULT_JSON missing',
                [
                    'translation_model_id' =>
                        $model->id,

                    'experimental_campaign_id' =>
                        $model->experimental_campaign_id,

                    'architecture' =>
                        $model->architecture,

                    'stdout' =>
                        $output,
                ]
            );


            throw new RuntimeException(
                'Les métriques KÉLOU n’ont pas été trouvées.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 20. Vérification de cohérence de l'architecture
        |--------------------------------------------------------------------------
        */

        $trainedArchitecture =
            $metrics[
                'architecture'
            ]
            ?? null;


        if (
            $trainedArchitecture !== null
            && $trainedArchitecture
                !== $model->architecture
        ) {

            $model->update([
                'status' => 'failed',
            ]);


            $this->refreshCampaignStatus(
                $model
            );


            Log::error(
                'KÉLOU architecture mismatch',
                [
                    'translation_model_id' =>
                        $model->id,

                    'experimental_campaign_id' =>
                        $model->experimental_campaign_id,

                    'requested_architecture' =>
                        $model->architecture,

                    'trained_architecture' =>
                        $trainedArchitecture,
                ]
            );


            throw new RuntimeException(
                'L’architecture entraînée ne correspond pas '
                . 'à l’architecture demandée.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 21. Vérification du tokenizer entraîné
        |--------------------------------------------------------------------------
        */

        $trainedTokenizer =
            $metrics[
                'tokenizer'
            ]
            ?? null;


        if (
            $trainedTokenizer !== null
            && $trainedTokenizer
                !== $tokenizer
        ) {

            $model->update([
                'status' => 'failed',
            ]);


            $this->refreshCampaignStatus(
                $model
            );


            Log::error(
                'KÉLOU tokenizer mismatch',
                [
                    'translation_model_id' =>
                        $model->id,

                    'requested_tokenizer' =>
                        $tokenizer,

                    'trained_tokenizer' =>
                        $trainedTokenizer,
                ]
            );


            throw new RuntimeException(
                'Le tokenizer réellement utilisé ne correspond pas '
                . 'au tokenizer demandé.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 22. Enrichissement des métriques
        |--------------------------------------------------------------------------
        */

        $metrics[
            'requested_hyperparameters'
        ] = [
            'epochs' =>
                $epochs,

            'batch_size' =>
                $batchSize,

            'learning_rate' =>
                $learningRate,

            'embedding_dim' =>
                $embeddingDim,

            'hidden_dim' =>
                $hiddenDim,

            'num_layers' =>
                $numLayers,

            'num_heads' =>
                $numHeads,

            'dropout' =>
                $dropout,

            'seed' =>
                $seed,

            'tokenizer' =>
                $tokenizer,

            'source_vocab_size' =>
                $sourceVocabSize,

            'target_vocab_size' =>
                $targetVocabSize,
        ];


        /*
        |--------------------------------------------------------------------------
        | 23. Sauvegarde des résultats
        |--------------------------------------------------------------------------
        */

        $model->update([
            'status' =>
                'completed',

            'bleu_score' =>
                $metrics['bleu']
                ?? null,

            'chrf_score' =>
                $metrics['chrf']
                ?? null,

            'ter_score' =>
                $metrics['ter']
                ?? null,

            'training_loss' =>
                $metrics[
                    'training_loss'
                ]
                ?? null,

            'validation_loss' =>
                $metrics[
                    'validation_loss'
                ]
                ?? null,

            'training_duration_seconds' =>
                $metrics[
                    'training_duration_seconds'
                ]
                ?? null,

            'trained_at' =>
                now(),

            'model_path' =>
                $this->normalizeGeneratedPath(
                    $metrics[
                        'model_path'
                    ]
                    ?? (
                        $outputDirectory
                        . '/best_model.pt'
                    )
                ),

            'tokenizer_path' =>
                $tokenizer
                    === 'sentencepiece'
                        ? $this->commonTokenizerDirectory(
                            $sourceTokenizerModel,
                            $targetTokenizerModel
                        )
                        : null,

            'metrics' =>
                $metrics,
        ]);


        /*
        |--------------------------------------------------------------------------
        | 24. Synchronisation de la campagne
        |--------------------------------------------------------------------------
        */

        $this->refreshCampaignStatus(
            $model
        );


        /*
        |--------------------------------------------------------------------------
        | 25. Journalisation finale
        |--------------------------------------------------------------------------
        */

        Log::info(
            'KÉLOU training completed',
            [
                'translation_model_id' =>
                    $model->id,

                'experimental_campaign_id' =>
                    $model->experimental_campaign_id,

                'architecture' =>
                    $metrics[
                        'architecture'
                    ]
                    ?? $model->architecture,

                'tokenizer' =>
                    $metrics[
                        'tokenizer'
                    ]
                    ?? $tokenizer,

                'bleu' =>
                    $metrics['bleu']
                    ?? null,

                'chrf' =>
                    $metrics['chrf']
                    ?? null,

                'ter' =>
                    $metrics['ter']
                    ?? null,

                'training_loss' =>
                    $metrics[
                        'training_loss'
                    ]
                    ?? null,

                'validation_loss' =>
                    $metrics[
                        'validation_loss'
                    ]
                    ?? null,

                'training_duration_seconds' =>
                    $metrics[
                        'training_duration_seconds'
                    ]
                    ?? null,

                'total_parameters' =>
                    $metrics[
                        'total_parameters'
                    ]
                    ?? null,

                'trainable_parameters' =>
                    $metrics[
                        'trainable_parameters'
                    ]
                    ?? null,

                'num_heads' =>
                    $metrics[
                        'num_heads'
                    ]
                    ?? $numHeads,

                'best_epoch' =>
                    $metrics[
                        'best_epoch'
                    ]
                    ?? null,

                'device' =>
                    $metrics['device']
                    ?? null,

                'model_path' =>
                    $metrics[
                        'model_path'
                    ]
                    ?? null,
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Résolution des modèles SentencePiece
    |--------------------------------------------------------------------------
    */

    private function resolveSentencePieceModels(
        TranslationModel $model,
        array $hyperparameters
    ): array {

        /*
        |--------------------------------------------------------------------------
        | 1. Chemins explicitement figés dans l'expérience
        |--------------------------------------------------------------------------
        */

        $source = $hyperparameters[
            'source_tokenizer_model'
        ] ?? null;

        $target = $hyperparameters[
            'target_tokenizer_model'
        ] ?? null;


        /*
        |--------------------------------------------------------------------------
        | 2. tokenizer_path peut pointer vers un répertoire
        |--------------------------------------------------------------------------
        */

        if (
            (
                ! $source
                || ! $target
            )
            && $model->tokenizer_path
        ) {

            $directory =
                $this->absolutePath(
                    $model->tokenizer_path
                );


            if (is_dir($directory)) {

                $sourceCandidate =
                    $directory
                    . DIRECTORY_SEPARATOR
                    . 'source.model';

                $targetCandidate =
                    $directory
                    . DIRECTORY_SEPARATOR
                    . 'target.model';


                if (
                    ! $source
                    && is_file(
                        $sourceCandidate
                    )
                ) {
                    $source =
                        $sourceCandidate;
                }


                if (
                    ! $target
                    && is_file(
                        $targetCandidate
                    )
                ) {
                    $target =
                        $targetCandidate;
                }
            }
        }


        /*
        |--------------------------------------------------------------------------
        | 3. Convention KÉLOU par version de dataset
        |--------------------------------------------------------------------------
        |
        | Exemple :
        |
        | training/output/tokenizers_v4/source.model
        | training/output/tokenizers_v4/target.model
        |
        */

        if (
            ! $source
            || ! $target
        ) {

            $directory = base_path(
                'training/output/tokenizers_v'
                . $model->dataset_version_id
            );


            if (! $source) {

                $candidate =
                    $directory
                    . DIRECTORY_SEPARATOR
                    . 'source.model';


                if (
                    is_file(
                        $candidate
                    )
                ) {
                    $source =
                        $candidate;
                }
            }


            if (! $target) {

                $candidate =
                    $directory
                    . DIRECTORY_SEPARATOR
                    . 'target.model';


                if (
                    is_file(
                        $candidate
                    )
                ) {
                    $target =
                        $candidate;
                }
            }
        }


        /*
        |--------------------------------------------------------------------------
        | Conversion finale en chemins absolus
        |--------------------------------------------------------------------------
        */

        $source = $source
            ? $this->absolutePath(
                (string) $source
            )
            : null;


        $target = $target
            ? $this->absolutePath(
                (string) $target
            )
            : null;


        /*
        |--------------------------------------------------------------------------
        | Validation
        |--------------------------------------------------------------------------
        */

        if (
            ! $source
            || ! is_file($source)
        ) {
            throw new RuntimeException(
                'Le modèle SentencePiece source est introuvable '
                . 'pour l’expérience KÉLOU #'
                . $model->id
                . '.'
            );
        }


        if (
            ! $target
            || ! is_file($target)
        ) {
            throw new RuntimeException(
                'Le modèle SentencePiece cible est introuvable '
                . 'pour l’expérience KÉLOU #'
                . $model->id
                . '.'
            );
        }


        return [
            $source,
            $target,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Conversion d'un chemin en chemin absolu
    |--------------------------------------------------------------------------
    */

    private function absolutePath(
        string $path
    ): string {

        $path = trim(
            $path
        );


        if ($path === '') {
            return $path;
        }


        /*
        |--------------------------------------------------------------------------
        | Unix / Linux
        |--------------------------------------------------------------------------
        */

        if (
            str_starts_with(
                $path,
                DIRECTORY_SEPARATOR
            )
        ) {
            return $path;
        }


        /*
        |--------------------------------------------------------------------------
        | Windows
        |--------------------------------------------------------------------------
        */

        if (
            preg_match(
                '/^[A-Za-z]:[\\\\\/]/',
                $path
            ) === 1
        ) {
            return $path;
        }


        return base_path(
            $path
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Normalisation du chemin généré par Python
    |--------------------------------------------------------------------------
    */

    private function normalizeGeneratedPath(
        string $path
    ): string {

        return $this->absolutePath(
            $path
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Répertoire commun des tokenizers
    |--------------------------------------------------------------------------
    */

    private function commonTokenizerDirectory(
        ?string $source,
        ?string $target
    ): ?string {

        if (
            ! $source
            || ! $target
        ) {
            return null;
        }


        $sourceDirectory =
            dirname(
                $source
            );

        $targetDirectory =
            dirname(
                $target
            );


        return (
            $sourceDirectory
            === $targetDirectory
        )
            ? $sourceDirectory
            : null;
    }


    /*
    |--------------------------------------------------------------------------
    | Synchronisation du statut de la campagne
    |--------------------------------------------------------------------------
    */

    private function refreshCampaignStatus(
        TranslationModel $model
    ): void {

        if (
            ! $model->experimental_campaign_id
        ) {
            return;
        }


        $campaign = $model
            ->experimentalCampaign()
            ->first();


        if (! $campaign) {
            return;
        }


        /*
        |--------------------------------------------------------------------------
        | Recharge les modèles depuis la base
        |--------------------------------------------------------------------------
        */

        $models = $campaign
            ->translationModels()
            ->get();


        if ($models->isEmpty()) {
            return;
        }


        /*
        |--------------------------------------------------------------------------
        | Si au moins un modèle a échoué
        |--------------------------------------------------------------------------
        */

        if (
            $models->contains(
                fn (TranslationModel $item) =>
                    $item->status
                    === 'failed'
            )
        ) {

            $campaign->update([
                'status' => 'failed',
            ]);


            Log::warning(
                'KÉLOU experimental campaign marked as failed',
                [
                    'campaign_id' =>
                        $campaign->id,
                ]
            );

            return;
        }


        /*
        |--------------------------------------------------------------------------
        | Si tous les modèles sont terminés
        |--------------------------------------------------------------------------
        */

        if (
            $models->every(
                fn (TranslationModel $item) =>
                    $item->status
                    === 'completed'
            )
        ) {

            $campaign->update([
                'status' => 'completed',
            ]);


            Log::info(
                'KÉLOU experimental campaign completed',
                [
                    'campaign_id' =>
                        $campaign->id,

                    'models' =>
                        $models
                            ->pluck('id')
                            ->all(),
                ]
            );

            return;
        }


        /*
        |--------------------------------------------------------------------------
        | Sinon la campagne reste en cours
        |--------------------------------------------------------------------------
        */

        $campaign->update([
            'status' => 'running',
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Extraction TALAT_RESULT_JSON
    |--------------------------------------------------------------------------
    */

    private function extractMetrics(
        string $output
    ): ?array {

        $lines = preg_split(
            '/\R/',
            $output
        );


        if (! is_array($lines)) {
            return null;
        }


        foreach (
            $lines
            as $line
        ) {

            $line = trim(
                $line
            );


            if (
                ! str_starts_with(
                    $line,
                    'TALAT_RESULT_JSON='
                )
            ) {
                continue;
            }


            $json = substr(
                $line,
                strlen(
                    'TALAT_RESULT_JSON='
                )
            );


            $data = json_decode(
                $json,
                true
            );


            if (
                json_last_error()
                !== JSON_ERROR_NONE
            ) {

                Log::error(
                    'Invalid TALAT_RESULT_JSON',
                    [
                        'translation_model_id' =>
                            $this
                                ->translationModelId,

                        'json_error' =>
                            json_last_error_msg(),

                        'json' =>
                            $json,
                    ]
                );

                return null;
            }


            return is_array(
                $data
            )
                ? $data
                : null;
        }


        return null;
    }


    /*
    |--------------------------------------------------------------------------
    | Échec définitif du Job
    |--------------------------------------------------------------------------
    */

    public function failed(
        ?Throwable $exception
    ): void {

        $model = TranslationModel::query()
            ->find(
                $this->translationModelId
            );


        if (! $model) {

            Log::error(
                'KÉLOU training job failed - model missing',
                [
                    'translation_model_id' =>
                        $this
                            ->translationModelId,

                    'message' =>
                        $exception
                            ?->getMessage(),
                ]
            );

            return;
        }


        /*
        |--------------------------------------------------------------------------
        | Modèle failed
        |--------------------------------------------------------------------------
        */

        $model->update([
            'status' => 'failed',
        ]);


        /*
        |--------------------------------------------------------------------------
        | Campagne éventuelle
        |--------------------------------------------------------------------------
        */

        if (
            $model->experimental_campaign_id
        ) {

            $model
                ->experimentalCampaign()
                ->update([
                    'status' => 'failed',
                ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Journal final
        |--------------------------------------------------------------------------
        */

        Log::error(
            'KÉLOU training job failed',
            [
                'translation_model_id' =>
                    $this
                        ->translationModelId,

                'experimental_campaign_id' =>
                    $model
                        ->experimental_campaign_id,

                'architecture' =>
                    $model->architecture,

                'message' =>
                    $exception
                        ?->getMessage(),

                'exception' =>
                    $exception
                        ? get_class(
                            $exception
                        )
                        : null,
            ]
        );
    }
}