<?php

namespace App\Jobs;

use App\Models\ExperimentalCampaign;
use App\Models\TranslationModel;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class RunExperimentalCampaignJob implements ShouldQueue
{
    use Queueable;

    /*
    |--------------------------------------------------------------------------
    | Configuration du Job
    |--------------------------------------------------------------------------
    */

    public int $timeout = 60;

    public int $tries = 1;


    public function __construct(
        public int $campaignId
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
        | 1. Chargement de la campagne
        |--------------------------------------------------------------------------
        */

        $campaign = ExperimentalCampaign::query()
            ->with([
                'translationModels.datasetVersion',
            ])
            ->findOrFail(
                $this->campaignId
            );


        /*
        |--------------------------------------------------------------------------
        | 2. Journalisation du démarrage
        |--------------------------------------------------------------------------
        */

        Log::info(
            'KÉLOU experimental campaign orchestration started',
            [
                'campaign_id' =>
                    $campaign->id,

                'campaign_name' =>
                    $campaign->name,

                'status' =>
                    $campaign->status,

                'dataset_version_id' =>
                    $campaign->dataset_version_id
                    ?? null,
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | 3. Tri scientifique des architectures
        |--------------------------------------------------------------------------
        */

        $models = $campaign
            ->translationModels
            ->sortBy(
                function (
                    TranslationModel $model
                ) {
                    return match (
                        $model->architecture
                    ) {
                        'seq2seq_lstm' =>
                            1,

                        'seq2seq_attention' =>
                            2,

                        'transformer' =>
                            3,

                        default =>
                            99,
                    };
                }
            )
            ->values();


        /*
        |--------------------------------------------------------------------------
        | 4. Vérification du nombre d'expériences
        |--------------------------------------------------------------------------
        */

        if (
            $models->count()
            !== 3
        ) {
            throw new RuntimeException(
                'La campagne doit contenir exactement trois expériences : '
                . 'Seq2Seq LSTM, Seq2Seq Attention et Transformer.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 5. Vérification des architectures
        |--------------------------------------------------------------------------
        */

        $architectures = $models
            ->pluck(
                'architecture'
            )
            ->values()
            ->all();


        $expectedArchitectures = [
            'seq2seq_lstm',
            'seq2seq_attention',
            'transformer',
        ];


        if (
            $architectures
            !== $expectedArchitectures
        ) {
            throw new RuntimeException(
                'Les architectures de la campagne sont incomplètes, '
                . 'dupliquées ou incorrectement configurées.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 6. Vérification du dataset de chaque expérience
        |--------------------------------------------------------------------------
        */

        foreach (
            $models
            as $model
        ) {

            if (
                ! $model->dataset_version_id
            ) {
                throw new RuntimeException(
                    'L’expérience #'
                    . $model->id
                    . ' ne possède aucun dataset.'
                );
            }


            if (
                ! $model->datasetVersion
            ) {
                throw new RuntimeException(
                    'La version du dataset associée à l’expérience #'
                    . $model->id
                    . ' est introuvable.'
                );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | 7. Vérification de cohérence du dataset
        |--------------------------------------------------------------------------
        |
        | Les trois architectures doivent être comparées
        | sur exactement la même version de dataset.
        |
        */

        $datasetVersionIds = $models
            ->pluck(
                'dataset_version_id'
            )
            ->unique()
            ->values();


        if (
            $datasetVersionIds->count()
            !== 1
        ) {
            throw new RuntimeException(
                'Toutes les expériences d’une campagne comparative '
                . 'doivent utiliser exactement la même version du dataset.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | 8. Passage de la campagne à running
        |--------------------------------------------------------------------------
        */

        $campaign->update([
            'status' =>
                'running',
        ]);


        /*
        |--------------------------------------------------------------------------
        | 9. Réinitialisation des expériences échouées
        |--------------------------------------------------------------------------
        |
        | Une expérience déjà completed reste intacte.
        |
        */

        TranslationModel::query()
            ->where(
                'experimental_campaign_id',
                $campaign->id
            )
            ->where(
                'status',
                'failed'
            )
            ->update([
                'status' =>
                    'draft',
            ]);


        /*
        |--------------------------------------------------------------------------
        | 10. Recharge après réinitialisation
        |--------------------------------------------------------------------------
        */

        $models = TranslationModel::query()
            ->where(
                'experimental_campaign_id',
                $campaign->id
            )
            ->get()
            ->sortBy(
                function (
                    TranslationModel $model
                ) {
                    return match (
                        $model->architecture
                    ) {
                        'seq2seq_lstm' =>
                            1,

                        'seq2seq_attention' =>
                            2,

                        'transformer' =>
                            3,

                        default =>
                            99,
                    };
                }
            )
            ->values();


        /*
        |--------------------------------------------------------------------------
        | 11. Construction de la chaîne
        |--------------------------------------------------------------------------
        |
        | Les modèles completed ne sont pas réentraînés.
        |
        */

        $jobs = [];


        foreach (
            $models
            as $model
        ) {

            if (
                $model->status
                === 'completed'
            ) {
                continue;
            }


            $jobs[] =
                new TrainTranslationModelJob(
                    $model->id
                );
        }


        /*
        |--------------------------------------------------------------------------
        | 12. Tous les modèles sont déjà terminés
        |--------------------------------------------------------------------------
        */

        if (
            empty(
                $jobs
            )
        ) {

            $campaign->update([
                'status' =>
                    'completed',
            ]);


            Log::info(
                'KÉLOU experimental campaign already completed',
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
        | 13. Journalisation avant dispatch
        |--------------------------------------------------------------------------
        */

        Log::info(
            'KÉLOU experimental campaign jobs prepared',
            [
                'campaign_id' =>
                    $campaign->id,

                'all_model_ids' =>
                    $models
                        ->pluck('id')
                        ->all(),

                'pending_model_ids' =>
                    collect(
                        $jobs
                    )
                        ->map(
                            fn (
                                TrainTranslationModelJob $job
                            ) =>
                                $job
                                    ->translationModelId
                        )
                        ->values()
                        ->all(),

                'architectures' =>
                    $models
                        ->pluck(
                            'architecture'
                        )
                        ->all(),

                'dataset_version_id' =>
                    $datasetVersionIds
                        ->first(),
            ]
        );


        /*
        |--------------------------------------------------------------------------
        | 14. Chaîne séquentielle
        |--------------------------------------------------------------------------
        |
        | L'ordre est volontaire :
        |
        | 1. Seq2Seq LSTM
        | 2. Seq2Seq Attention
        | 3. Transformer
        |
        | Cela évite d'exécuter plusieurs entraînements lourds
        | simultanément sur la même machine.
        |
        */

        Bus::chain(
            $jobs
        )
            ->catch(
                function (
                    Throwable $exception
                ) use (
                    $campaign
                ) {

                    ExperimentalCampaign::query()
                        ->whereKey(
                            $campaign->id
                        )
                        ->update([
                            'status' =>
                                'failed',
                        ]);


                    Log::error(
                        'KÉLOU experimental campaign chain failed',
                        [
                            'campaign_id' =>
                                $campaign->id,

                            'message' =>
                                $exception
                                    ->getMessage(),

                            'exception' =>
                                get_class(
                                    $exception
                                ),
                        ]
                    );
                }
            )
            ->dispatch();


        /*
        |--------------------------------------------------------------------------
        | 15. Journalisation du dispatch
        |--------------------------------------------------------------------------
        */

        Log::info(
            'KÉLOU experimental campaign dispatched',
            [
                'campaign_id' =>
                    $campaign->id,

                'models' =>
                    $models
                        ->pluck('id')
                        ->all(),

                'jobs_count' =>
                    count(
                        $jobs
                    ),
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Échec définitif du Job d'orchestration
    |--------------------------------------------------------------------------
    */

    public function failed(
        ?Throwable $exception
    ): void {

        ExperimentalCampaign::query()
            ->whereKey(
                $this->campaignId
            )
            ->update([
                'status' =>
                    'failed',
            ]);


        Log::error(
            'KÉLOU campaign orchestration job failed',
            [
                'campaign_id' =>
                    $this
                        ->campaignId,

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