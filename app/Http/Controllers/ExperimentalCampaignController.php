<?php

namespace App\Http\Controllers;

use App\Jobs\RunExperimentalCampaignJob;
use App\Models\ApplicationSetting;
use App\Models\DatasetVersion;
use App\Models\ExperimentalCampaign;
use App\Models\TranslationModel;
use App\Services\TrainingEnvironmentService;
use App\Services\TrainingWorkerService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExperimentalCampaignController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Liste des campagnes
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        $campaigns = ExperimentalCampaign::query()
            ->with([
                'datasetVersion',
                'translationModels',
            ])
            ->latest()
            ->paginate(20);

        $trainingEnvironment =
            app(TrainingEnvironmentService::class)
                ->diagnose();

        $workerStatus =
            app(TrainingWorkerService::class)
                ->status();

        return view(
            'campaigns.index',
            compact(
                'campaigns',
                'trainingEnvironment',
                'workerStatus'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Formulaire de création
    |--------------------------------------------------------------------------
    */

    public function create(): View
    {
        $datasetVersions = DatasetVersion::query()
            ->latest()
            ->get();

        $defaults = $this->campaignDefaults();

        return view(
            'campaigns.create',
            compact(
                'datasetVersions',
                'defaults'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Création d'une campagne
    |--------------------------------------------------------------------------
    */

    public function store(
        Request $request
    ): RedirectResponse {

        $defaults = $this->campaignDefaults();

        /*
        |--------------------------------------------------------------------------
        | Valeurs par défaut issues de /settings
        |--------------------------------------------------------------------------
        */

        $request->merge([
            'epochs' =>
                $request->filled('epochs')
                    ? $request->input('epochs')
                    : $defaults['training']['epochs'],

            'batch_size' =>
                $request->filled('batch_size')
                    ? $request->input('batch_size')
                    : $defaults['training']['batch_size'],

            'learning_rate' =>
                $request->filled('learning_rate')
                    ? $request->input('learning_rate')
                    : $defaults['training']['learning_rate'],

            'embedding_dim' =>
                $request->filled('embedding_dim')
                    ? $request->input('embedding_dim')
                    : $defaults['training']['embedding_dim'],

            'hidden_dim' =>
                $request->filled('hidden_dim')
                    ? $request->input('hidden_dim')
                    : $defaults['training']['hidden_dim'],

            'num_layers' =>
                $request->filled('num_layers')
                    ? $request->input('num_layers')
                    : $defaults['training']['num_layers'],

            'num_heads' =>
                $request->filled('num_heads')
                    ? $request->input('num_heads')
                    : $defaults['training']['num_heads'],

            'dropout' =>
                $request->filled('dropout')
                    ? $request->input('dropout')
                    : $defaults['training']['dropout'],

            'seed' =>
                $request->filled('seed')
                    ? $request->input('seed')
                    : $defaults['dataset']['seed'],
        ]);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'dataset_version_id' => [
                'required',
                'integer',
                'exists:dataset_versions,id',
            ],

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
            ],

            'learning_rate' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'embedding_dim' => [
                'required',
                'integer',
                'min:1',
            ],

            'hidden_dim' => [
                'required',
                'integer',
                'min:1',
            ],

            'num_layers' => [
                'required',
                'integer',
                'min:1',
            ],

            'num_heads' => [
                'required',
                'integer',
                'min:1',
            ],

            'dropout' => [
                'required',
                'numeric',
                'min:0',
                'max:1',
            ],

            'seed' => [
                'required',
                'integer',
                'min:0',
            ],

            'description' => [
                'nullable',
                'string',
            ],
        ]);


        /*
        |--------------------------------------------------------------------------
        | Vérification Transformer
        |--------------------------------------------------------------------------
        */

        if (
            $validated['embedding_dim']
            % $validated['num_heads']
            !== 0
        ) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'La dimension d’embedding doit être divisible par le nombre de têtes d’attention.'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Création atomique
        |--------------------------------------------------------------------------
        */

        DB::transaction(
            function () use (
                $validated,
                $defaults
            ) {

                /*
                |--------------------------------------------------------------------------
                | Création de la campagne
                |--------------------------------------------------------------------------
                */

                $campaign = ExperimentalCampaign::create([
                    ...$validated,

                    'status' => 'draft',

                    'created_by' => auth()->id(),
                ]);


                /*
                |--------------------------------------------------------------------------
                | Architectures KÉLOU
                |--------------------------------------------------------------------------
                */

                $architectures = [
                    [
                        'name' =>
                            $campaign->name
                            . ' - Seq2Seq LSTM',

                        'architecture' =>
                            'seq2seq_lstm',

                        'hidden_dim' =>
                            $campaign->hidden_dim,

                        'num_heads' =>
                            null,
                    ],

                    [
                        'name' =>
                            $campaign->name
                            . ' - Seq2Seq Attention',

                        'architecture' =>
                            'seq2seq_attention',

                        'hidden_dim' =>
                            $campaign->hidden_dim,

                        'num_heads' =>
                            null,
                    ],

                    [
                        'name' =>
                            $campaign->name
                            . ' - Transformer',

                        'architecture' =>
                            'transformer',

                        /*
                        | Pour le Transformer, hidden_dim
                        | représente dim_feedforward.
                        */

                        'hidden_dim' =>
                            $campaign->hidden_dim,

                        'num_heads' =>
                            $campaign->num_heads,
                    ],
                ];


                /*
                |--------------------------------------------------------------------------
                | Création des expériences
                |--------------------------------------------------------------------------
                */

                foreach (
                    $architectures
                    as $configuration
                ) {

                    $snapshot = [
                        'settings_snapshot' => [
                            'dataset' => [
                                'seed' =>
                                    $campaign->seed,
                            ],

                            'tokenizer' => [
                                'type' =>
                                    $defaults['tokenizer']['type'],

                                'source_vocab_size' =>
                                    $defaults['tokenizer']['source_vocab_size'],

                                'target_vocab_size' =>
                                    $defaults['tokenizer']['target_vocab_size'],
                            ],

                            'training' => [
                                'epochs' =>
                                    $campaign->epochs,

                                'batch_size' =>
                                    $campaign->batch_size,

                                'learning_rate' =>
                                    $campaign->learning_rate,

                                'embedding_dim' =>
                                    $campaign->embedding_dim,

                                'hidden_dim' =>
                                    $configuration['hidden_dim'],

                                'num_layers' =>
                                    $campaign->num_layers,

                                'num_heads' =>
                                    $configuration['num_heads'],

                                'dropout' =>
                                    $campaign->dropout,

                                'optimizer' =>
                                    $defaults['training']['optimizer'],

                                'checkpoint_metric' =>
                                    $defaults['training']['checkpoint_metric'],
                            ],

                            'inference' => [
                                'decoding' =>
                                    $defaults['inference']['decoding'],

                                'beam_size' =>
                                    $defaults['inference']['beam_size'],

                                'length_penalty' =>
                                    $defaults['inference']['length_penalty'],

                                'no_repeat_ngram_size' =>
                                    $defaults['inference']['no_repeat_ngram_size'],

                                'max_translation_length' =>
                                    $defaults['inference']['max_translation_length'],
                            ],

                            'evaluation' => [
                                'protocol_name' =>
                                    $defaults['evaluation']['protocol_name'],

                                'protocol_version' =>
                                    $defaults['evaluation']['protocol_version'],
                            ],
                        ],

                        'created_from_global_settings' =>
                            true,

                        'campaign_id' =>
                            $campaign->id,
                    ];


                    TranslationModel::create([
                        'name' =>
                            $configuration['name'],

                        'version' =>
                            'campaign-'
                            . $campaign->id,

                        'architecture' =>
                            $configuration[
                                'architecture'
                            ],

                        'framework' =>
                            'pytorch',

                        'experimental_campaign_id' =>
                            $campaign->id,

                        'dataset_version_id' =>
                            $campaign->dataset_version_id,

                        'source_language' =>
                            'ar_td_latin',

                        'target_language' =>
                            'fr',

                        'status' =>
                            'draft',

                        'is_active' =>
                            false,

                        'epochs' =>
                            $campaign->epochs,

                        'batch_size' =>
                            $campaign->batch_size,

                        'learning_rate' =>
                            $campaign->learning_rate,

                        'embedding_dim' =>
                            $campaign->embedding_dim,

                        'hidden_dim' =>
                            $configuration[
                                'hidden_dim'
                            ],

                        'num_layers' =>
                            $campaign->num_layers,

                        'num_heads' =>
                            $configuration[
                                'num_heads'
                            ],

                        'dropout' =>
                            $campaign->dropout,

                        'seed' =>
                            $campaign->seed,

                        'hyperparameters' =>
                            $snapshot,

                        'description' =>
                            'Expérience générée automatiquement '
                            . 'par la campagne '
                            . $campaign->name
                            . '.',

                        'notes' =>
                            'Campagne expérimentale homogène KÉLOU.',

                        'created_by' =>
                            auth()->id(),
                    ]);
                }
            }
        );


        return redirect()
            ->route(
                'campaigns.index'
            )
            ->with(
                'success',
                'La campagne expérimentale a été créée avec ses trois architectures.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Lancer une campagne
    |--------------------------------------------------------------------------
    */

    public function run(
        ExperimentalCampaign $campaign,
        TrainingEnvironmentService $environment,
        TrainingWorkerService $worker
    ): RedirectResponse {

        /*
        |--------------------------------------------------------------------------
        | Statut de la campagne
        |--------------------------------------------------------------------------
        */

        if ($campaign->status === 'queued') {
            return back()->with(
                'error',
                'Cette campagne est déjà placée dans la file d’attente.'
            );
        }

        if ($campaign->status === 'running') {
            return back()->with(
                'error',
                'Cette campagne est déjà en cours d’exécution.'
            );
        }

        if ($campaign->status === 'completed') {
            return back()->with(
                'error',
                'Cette campagne est déjà terminée.'
            );
        }


        $models = $campaign
            ->translationModels()
            ->get();


        /*
        |--------------------------------------------------------------------------
        | Vérification du nombre d'expériences
        |--------------------------------------------------------------------------
        */

        if ($models->count() !== 3) {
            return back()->with(
                'error',
                'La campagne doit contenir exactement trois expériences.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Vérification des architectures
        |--------------------------------------------------------------------------
        */

        $architectures = $models
            ->pluck('architecture')
            ->sort()
            ->values()
            ->all();

        $expectedArchitectures = collect([
            'seq2seq_lstm',
            'seq2seq_attention',
            'transformer',
        ])
            ->sort()
            ->values()
            ->all();

        if (
            $architectures
            !== $expectedArchitectures
        ) {
            return back()->with(
                'error',
                'Les trois architectures attendues ne sont pas présentes dans la campagne.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Vérification des modèles déjà occupés
        |--------------------------------------------------------------------------
        */

        if (
            $models->contains(
                fn (TranslationModel $model) =>
                    in_array(
                        $model->status,
                        ['queued', 'training'],
                        true
                    )
            )
        ) {
            return back()->with(
                'error',
                'Une expérience de cette campagne est déjà en attente ou en cours d’entraînement.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Diagnostic de l'environnement KÉLOU
        |--------------------------------------------------------------------------
        */

        $diagnostic =
            $environment->diagnose();

        if (
            ! ($diagnostic['ready'] ?? false)
        ) {
            return back()->with(
                'error',
                'L’environnement d’entraînement KÉLOU n’est pas prêt. '
                . 'Vérifiez Python, la queue et la base de données avant de relancer.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Vérification / démarrage automatique du worker
        |--------------------------------------------------------------------------
        */

        try {

            $workerResult =
                $worker->start();

        } catch (\Throwable $e) {

            report($e);

            return back()->with(
                'error',
                'Le moteur d’entraînement KÉLOU n’a pas pu être démarré.'
            );
        }

        if (
            ! ($workerResult['success'] ?? false)
        ) {
            return back()->with(
                'error',
                $workerResult['message']
                ?? 'Le worker KÉLOU n’est pas disponible.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Réinitialisation éventuelle des modèles en échec
        |--------------------------------------------------------------------------
        |
        | Les identifiants sont conservés pour pouvoir restaurer leur état
        | si le dispatch de la campagne échoue.
        |
        */

        $failedModelIds = $models
            ->where('status', 'failed')
            ->pluck('id')
            ->values()
            ->all();

        if (! empty($failedModelIds)) {
            TranslationModel::query()
                ->whereIn('id', $failedModelIds)
                ->update([
                    'status' => 'draft',
                ]);
        }


        /*
        |--------------------------------------------------------------------------
        | Passage au statut queued
        |--------------------------------------------------------------------------
        |
        | La campagne ne passera à "running" que lorsque
        | RunExperimentalCampaignJob sera réellement pris en charge
        | par le worker.
        |
        */

        $previousStatus =
            $campaign->status;

        $campaign->update([
            'status' => 'queued',
        ]);


        /*
        |--------------------------------------------------------------------------
        | Dispatch
        |--------------------------------------------------------------------------
        */

        try {

            RunExperimentalCampaignJob::dispatch(
                $campaign->id
            )
                ->onConnection(
                    (string) config(
                        'training.queue.connection',
                        'database'
                    )
                )
                ->onQueue(
                    (string) config(
                        'training.queue.name',
                        'default'
                    )
                );

        } catch (\Throwable $e) {

            $campaign->update([
                'status' =>
                    in_array(
                        $previousStatus,
                        ['draft', 'failed'],
                        true
                    )
                        ? $previousStatus
                        : 'draft',
            ]);

            if (! empty($failedModelIds)) {
                TranslationModel::query()
                    ->whereIn('id', $failedModelIds)
                    ->update([
                        'status' => 'failed',
                    ]);
            }

            report($e);

            return back()->with(
                'error',
                'Impossible de placer la campagne expérimentale dans la file d’attente.'
            );
        }


        return back()->with(
            'success',
            'La campagne expérimentale a été placée dans la file d’attente KÉLOU. '
            . 'Le worker est actif et les architectures seront entraînées séquentiellement.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Comparaison scientifique
    |--------------------------------------------------------------------------
    */

    public function comparison(
        ExperimentalCampaign $campaign
    ): View {

        $campaign->load([
            'datasetVersion',
            'creator',

            'translationModels' =>
                function ($query) {
                    $query->orderBy('id');
                },
        ]);


        $models =
            $campaign->translationModels;


        $completedModels = $models
            ->where(
                'status',
                'completed'
            )
            ->values();


        /*
        |--------------------------------------------------------------------------
        | Meilleur BLEU
        |--------------------------------------------------------------------------
        */

        $bestBleu = $completedModels
            ->filter(
                fn ($model) =>
                    $model->bleu_score
                    !== null
            )
            ->sortByDesc(
                fn ($model) =>
                    (float)
                    $model->bleu_score
            )
            ->first();


        /*
        |--------------------------------------------------------------------------
        | Meilleur chrF
        |--------------------------------------------------------------------------
        */

        $bestChrf = $completedModels
            ->filter(
                fn ($model) =>
                    $model->chrf_score
                    !== null
            )
            ->sortByDesc(
                fn ($model) =>
                    (float)
                    $model->chrf_score
            )
            ->first();


        /*
        |--------------------------------------------------------------------------
        | Meilleur TER
        |--------------------------------------------------------------------------
        */

        $bestTer = $completedModels
            ->filter(
                fn ($model) =>
                    $model->ter_score
                    !== null
            )
            ->sortBy(
                fn ($model) =>
                    (float)
                    $model->ter_score
            )
            ->first();


        /*
        |--------------------------------------------------------------------------
        | Meilleure Validation Loss
        |--------------------------------------------------------------------------
        */

        $bestValidationLoss =
            $completedModels
                ->filter(
                    fn ($model) =>
                        $model->validation_loss
                        !== null
                )
                ->sortBy(
                    fn ($model) =>
                        (float)
                        $model->validation_loss
                )
                ->first();


        /*
        |--------------------------------------------------------------------------
        | Meilleure Training Loss
        |--------------------------------------------------------------------------
        */

        $bestTrainingLoss =
            $completedModels
                ->filter(
                    fn ($model) =>
                        $model->training_loss
                        !== null
                )
                ->sortBy(
                    fn ($model) =>
                        (float)
                        $model->training_loss
                )
                ->first();


        /*
        |--------------------------------------------------------------------------
        | Modèle le plus rapide
        |--------------------------------------------------------------------------
        */

        $fastestModel =
            $completedModels
                ->filter(
                    fn ($model) =>
                        $model
                            ->training_duration_seconds
                        !== null
                )
                ->sortBy(
                    fn ($model) =>
                        (int)
                        $model
                            ->training_duration_seconds
                )
                ->first();


        /*
        |--------------------------------------------------------------------------
        | Modèle le plus compact
        |--------------------------------------------------------------------------
        */

        $smallestModel =
            $completedModels
                ->filter(
                    fn ($model) =>
                        data_get(
                            $model->metrics,
                            'total_parameters'
                        ) !== null
                )
                ->sortBy(
                    fn ($model) =>
                        (int) data_get(
                            $model->metrics,
                            'total_parameters'
                        )
                )
                ->first();


        /*
        |--------------------------------------------------------------------------
        | Classements
        |--------------------------------------------------------------------------
        */

        $bleuRanking = $completedModels
            ->filter(
                fn ($model) =>
                    $model->bleu_score
                    !== null
            )
            ->sortByDesc(
                fn ($model) =>
                    (float)
                    $model->bleu_score
            )
            ->values();


        $chrfRanking = $completedModels
            ->filter(
                fn ($model) =>
                    $model->chrf_score
                    !== null
            )
            ->sortByDesc(
                fn ($model) =>
                    (float)
                    $model->chrf_score
            )
            ->values();


        $terRanking = $completedModels
            ->filter(
                fn ($model) =>
                    $model->ter_score
                    !== null
            )
            ->sortBy(
                fn ($model) =>
                    (float)
                    $model->ter_score
            )
            ->values();


        /*
        |--------------------------------------------------------------------------
        | Homogénéité expérimentale
        |--------------------------------------------------------------------------
        */

        $homogeneous = $this
            ->isHomogeneous(
                $models
            );


        /*
        |--------------------------------------------------------------------------
        | Progression
        |--------------------------------------------------------------------------
        */

        $totalModels =
            $models->count();


        $completedCount = $models
            ->where(
                'status',
                'completed'
            )
            ->count();


        $failedCount = $models
            ->where(
                'status',
                'failed'
            )
            ->count();


        $queuedCount = $models
            ->where(
                'status',
                'queued'
            )
            ->count();


        $trainingCount = $models
            ->where(
                'status',
                'training'
            )
            ->count();


        $draftCount = $models
            ->where(
                'status',
                'draft'
            )
            ->count();


        $progress = (
            $totalModels > 0
        )
            ? round(
                (
                    $completedCount
                    / $totalModels
                )
                * 100
            )
            : 0;


        return view(
            'campaigns.comparison',
            compact(
                'campaign',
                'models',
                'completedModels',

                'bestBleu',
                'bestChrf',
                'bestTer',

                'bestValidationLoss',
                'bestTrainingLoss',

                'fastestModel',
                'smallestModel',

                'bleuRanking',
                'chrfRanking',
                'terRanking',

                'homogeneous',

                'totalModels',
                'completedCount',
                'failedCount',
                'queuedCount',
                'trainingCount',
                'draftCount',
                'progress'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Rapport scientifique HTML
    |--------------------------------------------------------------------------
    */

    public function report(
        ExperimentalCampaign $campaign
    ): View {

        $data =
            $this->prepareReportData(
                $campaign
            );


        return view(
            'campaigns.report',
            $data
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Rapport scientifique PDF
    |--------------------------------------------------------------------------
    */

    public function reportPdf(
        ExperimentalCampaign $campaign
    ) {

        /*
        |--------------------------------------------------------------------------
        | Préparation des données
        |--------------------------------------------------------------------------
        */

        $data =
            $this->prepareReportData(
                $campaign
            );


        /*
        |--------------------------------------------------------------------------
        | Date dédiée au document PDF
        |--------------------------------------------------------------------------
        */

        $data['generatedAt'] =
            now();


        /*
        |--------------------------------------------------------------------------
        | Génération DomPDF
        |--------------------------------------------------------------------------
        */

        $pdf = Pdf::loadView(
            'campaigns.report-pdf',
            $data
        )
            ->setPaper(
                'a4',
                'portrait'
            );


        /*
        |--------------------------------------------------------------------------
        | Nom du fichier
        |--------------------------------------------------------------------------
        */

        $campaignName =
            preg_replace(
                '/[^A-Za-z0-9\-_]/',
                '_',
                $campaign->name
            );


        $fileName =
            'KÉLOU_Rapport_'
            . $campaignName
            . '_'
            . now()->format(
                'Ymd_His'
            )
            . '.pdf';


        /*
        |--------------------------------------------------------------------------
        | Téléchargement
        |--------------------------------------------------------------------------
        */

        return $pdf->download(
            $fileName
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Préparation commune des données du rapport
    |--------------------------------------------------------------------------
    */

    private function prepareReportData(
        ExperimentalCampaign $campaign
    ): array {
        $campaign->load([
            'datasetVersion',
            'creator',
            'translationModels' => fn ($query) => $query->orderBy('id'),
        ]);

        $models = $campaign->translationModels
            ->where('status', 'completed')
            ->values();

        if ($models->isEmpty()) {
            abort(404, 'Aucun modèle terminé n’est disponible pour cette campagne.');
        }

        $bleuRanking = $models->filter(fn ($m) => $m->bleu_score !== null)
            ->sortByDesc(fn ($m) => (float) $m->bleu_score)->values();
        $chrfRanking = $models->filter(fn ($m) => $m->chrf_score !== null)
            ->sortByDesc(fn ($m) => (float) $m->chrf_score)->values();
        $terRanking = $models->filter(fn ($m) => $m->ter_score !== null)
            ->sortBy(fn ($m) => (float) $m->ter_score)->values();
        $validationLossRanking = $models->filter(fn ($m) => $m->validation_loss !== null)
            ->sortBy(fn ($m) => (float) $m->validation_loss)->values();

        $bestBleu = $bleuRanking->first();
        $bestChrf = $chrfRanking->first();
        $bestTer = $terRanking->first();
        $bestValidationLoss = $validationLossRanking->first();

        $mostCompactModel = $models
            ->filter(fn ($m) => data_get($m->metrics, 'total_parameters') !== null)
            ->sortBy(fn ($m) => (int) data_get($m->metrics, 'total_parameters'))
            ->first();

        $fastestModel = $models
            ->filter(fn ($m) => $m->training_duration_seconds !== null)
            ->sortBy(fn ($m) => (int) $m->training_duration_seconds)
            ->first();

        // Score interne de synthèse : ce n'est pas une métrique scientifique standard.
        $globalScores = $models->mapWithKeys(fn ($m) => [$m->id => 0])->all();
        foreach ([$bleuRanking, $chrfRanking, $terRanking, $validationLossRanking] as $ranking) {
            $count = $ranking->count();
            foreach ($ranking as $index => $model) {
                $globalScores[$model->id] += max(1, $count - $index);
            }
        }

        $bestGlobalModel = $models
            ->sortByDesc(fn ($m) => $globalScores[$m->id] ?? 0)
            ->first();

        $homogeneous = $this->isHomogeneous($models);
        $dataset = $campaign->datasetVersion;

        $datasetSummary = [
            'name' => $dataset?->name,
            'seed' => $dataset?->seed ?? $campaign->seed,
            'total_entries' => (int) ($dataset?->total_entries ?? 0),
            'train_count' => (int) ($dataset?->train_count ?? 0),
            'validation_count' => (int) ($dataset?->validation_count ?? 0),
            'test_count' => (int) ($dataset?->test_count ?? 0),
            'train_ratio' => $dataset?->train_ratio !== null ? (float) $dataset->train_ratio : null,
            'validation_ratio' => $dataset?->validation_ratio !== null ? (float) $dataset->validation_ratio : null,
            'test_ratio' => $dataset?->test_ratio !== null ? (float) $dataset->test_ratio : null,
            'corpus_hash' => $dataset?->corpus_hash,
        ];

        // Snapshot scientifique : priorité aux paramètres réellement stockés dans le modèle.
        $modelSnapshots = $models->mapWithKeys(function ($model) {
            $hp = is_array($model->hyperparameters) ? $model->hyperparameters : [];
            $metrics = is_array($model->metrics) ? $model->metrics : [];
            $snapshot = data_get($hp, 'settings_snapshot', []);

            return [$model->id => [
                'tokenizer' => data_get(
                    $snapshot,
                    'tokenizer.type',
                    data_get(
                        $hp,
                        'tokenizer',
                        $model->tokenizer_path ? 'sentencepiece' : 'word'
                    )
                ),

                'source_vocab_size' => data_get(
                    $snapshot,
                    'tokenizer.source_vocab_size',
                    data_get(
                        $hp,
                        'source_vocab_size',
                        data_get($metrics, 'source_vocab_size')
                    )
                ),

                'target_vocab_size' => data_get(
                    $snapshot,
                    'tokenizer.target_vocab_size',
                    data_get(
                        $hp,
                        'target_vocab_size',
                        data_get($metrics, 'target_vocab_size')
                    )
                ),

                'epochs' => (int) $model->epochs,
                'batch_size' => (int) $model->batch_size,
                'learning_rate' => (float) $model->learning_rate,
                'embedding_dim' => (int) $model->embedding_dim,
                'hidden_dim' => (int) $model->hidden_dim,
                'num_layers' => (int) $model->num_layers,
                'num_heads' => $model->num_heads !== null
                    ? (int) $model->num_heads
                    : null,
                'dropout' => (float) $model->dropout,
                'seed' => (int) $model->seed,

                'optimizer' => data_get(
                    $snapshot,
                    'training.optimizer',
                    data_get($hp, 'optimizer', data_get($metrics, 'optimizer'))
                ),

                'checkpoint_metric' => data_get(
                    $snapshot,
                    'training.checkpoint_metric',
                    data_get($hp, 'checkpoint_metric')
                ),

                'best_epoch' => data_get($metrics, 'best_epoch'),

                'decoding' => data_get(
                    $snapshot,
                    'inference.decoding',
                    data_get($metrics, 'decoding')
                ),

                'beam_size' => data_get(
                    $snapshot,
                    'inference.beam_size',
                    data_get($metrics, 'beam_size')
                ),

                'length_penalty' => data_get(
                    $snapshot,
                    'inference.length_penalty',
                    data_get($metrics, 'length_penalty')
                ),

                'no_repeat_ngram_size' => data_get(
                    $snapshot,
                    'inference.no_repeat_ngram_size',
                    data_get($metrics, 'no_repeat_ngram_size')
                ),

                'max_translation_length' => data_get(
                    $snapshot,
                    'inference.max_translation_length',
                    data_get(
                        $metrics,
                        'max_translation_length',
                        data_get($metrics, 'max_length')
                    )
                ),

                'evaluation_protocol_name' => data_get(
                    $snapshot,
                    'evaluation.protocol_name',
                    data_get($metrics, 'evaluation_protocol_name')
                ),

                'evaluation_protocol_version' => data_get(
                    $snapshot,
                    'evaluation.protocol_version',
                    data_get($metrics, 'evaluation_protocol_version')
                ),
            ]];
        });

        /*
        |--------------------------------------------------------------------------
        | Protocole scientifique de référence de la campagne
        |--------------------------------------------------------------------------
        |
        | Ce résumé est destiné aux vues HTML/PDF. Il reprend le snapshot
        | du premier modèle terminé. L'homogénéité est contrôlée séparément
        | par isHomogeneous().
        |
        */

        $referenceSnapshot = $modelSnapshots->first() ?? [];

        $scientificProtocol = [
            'tokenizer' => data_get($referenceSnapshot, 'tokenizer'),
            'source_vocab_size' => data_get($referenceSnapshot, 'source_vocab_size'),
            'target_vocab_size' => data_get($referenceSnapshot, 'target_vocab_size'),
            'optimizer' => data_get($referenceSnapshot, 'optimizer'),
            'checkpoint_metric' => data_get($referenceSnapshot, 'checkpoint_metric'),
            'decoding' => data_get($referenceSnapshot, 'decoding'),
            'beam_size' => data_get($referenceSnapshot, 'beam_size'),
            'length_penalty' => data_get($referenceSnapshot, 'length_penalty'),
            'no_repeat_ngram_size' => data_get($referenceSnapshot, 'no_repeat_ngram_size'),
            'max_translation_length' => data_get($referenceSnapshot, 'max_translation_length'),
            'evaluation_protocol_name' => data_get(
                $referenceSnapshot,
                'evaluation_protocol_name'
            ),
            'evaluation_protocol_version' => data_get(
                $referenceSnapshot,
                'evaluation_protocol_version'
            ),
        ];

        $scientificProtocol['metadata_complete'] = collect([
            'tokenizer',
            'source_vocab_size',
            'target_vocab_size',
            'optimizer',
            'checkpoint_metric',
            'decoding',
            'beam_size',
            'length_penalty',
            'no_repeat_ngram_size',
            'max_translation_length',
            'evaluation_protocol_name',
            'evaluation_protocol_version',
        ])->every(
            fn ($key) => data_get($scientificProtocol, $key) !== null
                && data_get($scientificProtocol, $key) !== ''
        );

        $definitions = [
            ['term' => 'BLEU', 'definition' => 'Métrique fondée sur la précision des n-grammes entre la traduction produite et la référence. Une valeur plus élevée est préférable.'],
            ['term' => 'chrF', 'definition' => 'Métrique calculée au niveau des caractères, utile face aux variations morphologiques et orthographiques. Une valeur plus élevée est préférable.'],
            ['term' => 'TER', 'definition' => 'Translation Edit Rate : quantité relative de modifications nécessaires pour atteindre la référence. Une valeur plus faible est préférable et le score peut dépasser 100.'],
            ['term' => 'Epoch', 'definition' => 'Un passage complet du modèle sur l’ensemble des données d’apprentissage.'],
            ['term' => 'Batch size', 'definition' => 'Nombre d’exemples traités avant une mise à jour des paramètres du modèle.'],
            ['term' => 'Learning rate', 'definition' => 'Amplitude des mises à jour appliquées aux poids du réseau pendant l’apprentissage.'],
            ['term' => 'Dropout', 'definition' => 'Technique de régularisation qui désactive aléatoirement certaines unités pendant l’entraînement afin de limiter le surapprentissage.'],
            ['term' => 'SentencePiece / BPE', 'definition' => 'Tokenisation en sous-unités permettant de mieux représenter les mots rares et les variations graphiques.'],
            ['term' => 'Optimiseur', 'definition' => 'Algorithme utilisé pour mettre à jour les paramètres du modèle pendant l’apprentissage.'],
            ['term' => 'Beam search', 'definition' => 'Stratégie de décodage qui conserve plusieurs hypothèses candidates à chaque étape afin de rechercher une meilleure séquence de sortie.'],
            ['term' => 'Protocole d’évaluation', 'definition' => 'Ensemble figé des règles de décodage et de calcul des métriques utilisé pour rendre les expériences comparables et reproductibles.'],
        ];

        $campaignText = mb_strtolower(trim((string) $campaign->name . ' ' . (string) $campaign->description));
        $isTechnicalCampaign = str_contains($campaignText, 'validation 1e')
            || str_contains($campaignText, 'technique')
            || str_contains($campaignText, 'pipeline validation');

        $interpretation = [];
        if ($bestBleu) $interpretation[] = $bestBleu->name . ' obtient le meilleur BLEU (' . number_format((float) $bestBleu->bleu_score, 4, '.', '') . ').';
        if ($bestChrf) $interpretation[] = $bestChrf->name . ' obtient le meilleur chrF (' . number_format((float) $bestChrf->chrf_score, 4, '.', '') . ').';
        if ($bestTer) $interpretation[] = $bestTer->name . ' obtient le TER le plus faible (' . number_format((float) $bestTer->ter_score, 4, '.', '') . ').';
        if ($bestValidationLoss) $interpretation[] = $bestValidationLoss->name . ' présente la plus faible perte de validation (' . number_format((float) $bestValidationLoss->validation_loss, 4, '.', '') . ').';
        if ($isTechnicalCampaign) $interpretation[] = 'Cette campagne est une validation technique du pipeline. Ses scores ne doivent pas servir à tirer des conclusions définitives sur les architectures.';
        if (! $homogeneous) $interpretation[] = 'Certaines conditions expérimentales diffèrent entre les modèles ; la comparaison doit être interprétée avec prudence.';

        $report = [
            'generated_at' => now(),
            'completed_models' => $models->count(),
            'homogeneous' => $homogeneous,
            'best_bleu' => $bestBleu,
            'best_chrf' => $bestChrf,
            'best_ter' => $bestTer,
            'best_validation_loss' => $bestValidationLoss,
            'most_compact_model' => $mostCompactModel,
            'fastest_model' => $fastestModel,
            'best_global_model' => $bestGlobalModel,
            'global_scores' => $globalScores,
            'dataset' => $datasetSummary,
            'scientific_protocol' => $scientificProtocol,
            'technical_campaign' => $isTechnicalCampaign,
        ];

        return compact(
            'campaign', 'models', 'bleuRanking', 'chrfRanking', 'terRanking',
            'validationLossRanking', 'bestBleu', 'bestChrf', 'bestTer',
            'bestValidationLoss', 'mostCompactModel', 'fastestModel',
            'bestGlobalModel', 'globalScores', 'homogeneous', 'datasetSummary',
            'modelSnapshots', 'scientificProtocol', 'definitions', 'interpretation',
            'isTechnicalCampaign', 'report'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Vérification d'homogénéité expérimentale
    |--------------------------------------------------------------------------
    */

    private function isHomogeneous(
        $models
    ): bool {

        if ($models->count() <= 1) {
            return true;
        }

        /*
        |--------------------------------------------------------------------------
        | Paramètres scientifiques communs
        |--------------------------------------------------------------------------
        |
        | hidden_dim et num_heads ne sont volontairement pas comparés ici :
        | ils peuvent avoir une signification ou une applicabilité différente
        | selon l'architecture. L'homogénéité concerne les conditions communes
        | nécessaires à une comparaison expérimentale équitable.
        |
        */

        $scientificSignature = function (TranslationModel $model): array {
            $hp = is_array($model->hyperparameters)
                ? $model->hyperparameters
                : [];

            $metrics = is_array($model->metrics)
                ? $model->metrics
                : [];

            $snapshot = data_get(
                $hp,
                'settings_snapshot',
                []
            );

            return [
                'dataset_version_id' =>
                    $model->dataset_version_id !== null
                        ? (int) $model->dataset_version_id
                        : null,

                'seed' =>
                    $model->seed !== null
                        ? (int) $model->seed
                        : null,

                'epochs' =>
                    $model->epochs !== null
                        ? (int) $model->epochs
                        : null,

                'batch_size' =>
                    $model->batch_size !== null
                        ? (int) $model->batch_size
                        : null,

                'learning_rate' =>
                    $model->learning_rate !== null
                        ? sprintf('%.12g', (float) $model->learning_rate)
                        : null,

                'embedding_dim' =>
                    $model->embedding_dim !== null
                        ? (int) $model->embedding_dim
                        : null,

                'num_layers' =>
                    $model->num_layers !== null
                        ? (int) $model->num_layers
                        : null,

                'dropout' =>
                    $model->dropout !== null
                        ? sprintf('%.12g', (float) $model->dropout)
                        : null,

                'tokenizer' => data_get(
                    $snapshot,
                    'tokenizer.type',
                    data_get(
                        $hp,
                        'tokenizer',
                        $model->tokenizer_path ? 'sentencepiece' : null
                    )
                ),

                'source_vocab_size' => data_get(
                    $snapshot,
                    'tokenizer.source_vocab_size',
                    data_get(
                        $hp,
                        'source_vocab_size',
                        data_get($metrics, 'source_vocab_size')
                    )
                ),

                'target_vocab_size' => data_get(
                    $snapshot,
                    'tokenizer.target_vocab_size',
                    data_get(
                        $hp,
                        'target_vocab_size',
                        data_get($metrics, 'target_vocab_size')
                    )
                ),

                'optimizer' => data_get(
                    $snapshot,
                    'training.optimizer',
                    data_get($hp, 'optimizer', data_get($metrics, 'optimizer'))
                ),

                'checkpoint_metric' => data_get(
                    $snapshot,
                    'training.checkpoint_metric',
                    data_get($hp, 'checkpoint_metric')
                ),

                'decoding' => data_get(
                    $snapshot,
                    'inference.decoding',
                    data_get($metrics, 'decoding')
                ),

                'beam_size' => data_get(
                    $snapshot,
                    'inference.beam_size',
                    data_get($metrics, 'beam_size')
                ),

                'length_penalty' => (($value = data_get(
                    $snapshot,
                    'inference.length_penalty',
                    data_get($metrics, 'length_penalty')
                )) !== null)
                    ? sprintf('%.12g', (float) $value)
                    : null,

                'no_repeat_ngram_size' => data_get(
                    $snapshot,
                    'inference.no_repeat_ngram_size',
                    data_get($metrics, 'no_repeat_ngram_size')
                ),

                'max_translation_length' => data_get(
                    $snapshot,
                    'inference.max_translation_length',
                    data_get(
                        $metrics,
                        'max_translation_length',
                        data_get($metrics, 'max_length')
                    )
                ),

                'evaluation_protocol_name' => data_get(
                    $snapshot,
                    'evaluation.protocol_name',
                    data_get($metrics, 'evaluation_protocol_name')
                ),

                'evaluation_protocol_version' => data_get(
                    $snapshot,
                    'evaluation.protocol_version',
                    data_get($metrics, 'evaluation_protocol_version')
                ),
            ];
        };

        $requiredKeys = [
            'dataset_version_id',
            'seed',
            'epochs',
            'batch_size',
            'learning_rate',
            'embedding_dim',
            'num_layers',
            'dropout',
            'tokenizer',
            'source_vocab_size',
            'target_vocab_size',
            'optimizer',
            'checkpoint_metric',
            'decoding',
            'beam_size',
            'length_penalty',
            'no_repeat_ngram_size',
            'max_translation_length',
            'evaluation_protocol_name',
            'evaluation_protocol_version',
        ];

        $referenceSignature = $scientificSignature(
            $models->first()
        );

        /*
        | Une ancienne campagne qui ne possède pas les métadonnées nécessaires
        | n'est pas déclarée homogène par défaut : son homogénéité scientifique
        | complète n'est simplement pas vérifiable avec le niveau d'exigence V2.
        */

        foreach ($requiredKeys as $key) {
            if (
                $referenceSignature[$key] === null
                || $referenceSignature[$key] === ''
            ) {
                return false;
            }
        }

        foreach ($models->skip(1) as $model) {
            $signature = $scientificSignature($model);

            foreach ($requiredKeys as $key) {
                if (
                    $signature[$key] === null
                    || $signature[$key] === ''
                    || $signature[$key] !== $referenceSignature[$key]
                ) {
                    return false;
                }
            }
        }

        return true;
    }


    /*
    |--------------------------------------------------------------------------
    | Valeurs par défaut des nouvelles campagnes
    |--------------------------------------------------------------------------
    */

    private function campaignDefaults(): array
    {
        return [
            'dataset' => [
                'seed' =>
                    (int) ApplicationSetting::getValue(
                        'dataset.seed',
                        2026
                    ),
            ],

            'tokenizer' => [
                'type' =>
                    (string) ApplicationSetting::getValue(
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

                'optimizer' =>
                    'adam',

                'checkpoint_metric' =>
                    'validation_loss',
            ],

            'inference' => [
                'decoding' =>
                    (string) ApplicationSetting::getValue(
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

            'evaluation' => [
                'protocol_name' =>
                    'kelou_standard',

                'protocol_version' =>
                    '1.0',
            ],
        ];
    }

}