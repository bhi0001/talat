<?php

namespace App\Http\Controllers;

use App\Jobs\TrainTranslationModelJob;
use App\Models\ApplicationSetting;
use App\Models\DatasetVersion;
use App\Models\TranslationModel;
use App\Services\TrainingEnvironmentService;
use App\Services\TrainingWorkerService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class TranslationModelController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Liste des expériences
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        $models = TranslationModel::query()
            ->with('datasetVersion')
            ->latest()
            ->paginate(20);

        $stats = [
            'total' => TranslationModel::count(),

            'draft' => TranslationModel::where(
                'status',
                'draft'
            )->count(),

            'queued' => TranslationModel::where(
                'status',
                'queued'
            )->count(),

            'training' => TranslationModel::where(
                'status',
                'training'
            )->count(),

            'completed' => TranslationModel::where(
                'status',
                'completed'
            )->count(),

            'failed' => TranslationModel::where(
                'status',
                'failed'
            )->count(),

            'active' => TranslationModel::where(
                'is_active',
                true
            )->count(),
        ];

        $bestBleu = TranslationModel::query()
            ->whereNotNull('bleu_score')
            ->orderByDesc('bleu_score')
            ->first();

        $bestChrf = TranslationModel::query()
            ->whereNotNull('chrf_score')
            ->orderByDesc('chrf_score')
            ->first();

        $trainingEnvironment =
            app(TrainingEnvironmentService::class)
                ->diagnose();

        $workerStatus =
            app(TrainingWorkerService::class)
                ->status();

        return view(
            'models.index',
            compact(
                'models',
                'stats',
                'bestBleu',
                'bestChrf',
                'trainingEnvironment',
                'workerStatus'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Création
    |--------------------------------------------------------------------------
    */

    public function create(): View
    {
        $datasetVersions = DatasetVersion::query()
            ->latest()
            ->get();

        $defaults = $this->experimentDefaults();

        return view(
            'models.create',
            compact(
                'datasetVersions',
                'defaults'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Enregistrement
    |--------------------------------------------------------------------------
    */

    public function store(
        Request $request
    ): RedirectResponse {

        $validated = $this->validateModelRequest(
            $request
        );

        $defaults = $this->experimentDefaults();

        $validated['epochs'] =
            $validated['epochs']
            ?? $defaults['training']['epochs'];

        $validated['batch_size'] =
            $validated['batch_size']
            ?? $defaults['training']['batch_size'];

        $validated['learning_rate'] =
            $validated['learning_rate']
            ?? $defaults['training']['learning_rate'];

        $validated['embedding_dim'] =
            $validated['embedding_dim']
            ?? $defaults['training']['embedding_dim'];

        $validated['hidden_dim'] =
            $validated['hidden_dim']
            ?? $defaults['training']['hidden_dim'];

        $validated['num_layers'] =
            $validated['num_layers']
            ?? $defaults['training']['num_layers'];

        $validated['dropout'] =
            $validated['dropout']
            ?? $defaults['training']['dropout'];

        $validated['seed'] =
            $validated['seed']
            ?? $defaults['dataset']['seed'];

        if (
            $validated['architecture']
            === 'transformer'
        ) {
            $validated['num_heads'] =
                $validated['num_heads']
                ?? $defaults['training']['num_heads'];

            if (
                $validated['embedding_dim']
                % $validated['num_heads']
                !== 0
            ) {
                Log::warning(
                    'KÉLOU MODEL STORE TRANSFORMER INVALID HEADS',
                    [
                        'user_id' => auth()->id(),
                        'name' => $validated['name'] ?? null,
                        'embedding_dim' => $validated['embedding_dim'],
                        'num_heads' => $validated['num_heads'],
                    ]
                );

                return back()
                    ->withInput()
                    ->with(
                        'error',
                        'Pour le Transformer, la dimension d’embedding doit être divisible par le nombre de têtes d’attention.'
                    );
            }

        } else {
            $validated['num_heads'] =
                $validated['num_heads']
                ?? null;
        }

        $validated['hyperparameters'] = [
            'settings_snapshot' => [
                'dataset' => [
                    'seed' => $validated['seed'],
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
                        $validated['epochs'],

                    'batch_size' =>
                        $validated['batch_size'],

                    'learning_rate' =>
                        $validated['learning_rate'],

                    'embedding_dim' =>
                        $validated['embedding_dim'],

                    'hidden_dim' =>
                        $validated['hidden_dim'],

                    'num_layers' =>
                        $validated['num_layers'],

                    'num_heads' =>
                        $validated['num_heads'],

                    'dropout' =>
                        $validated['dropout'],
                ],
            ],

            'created_from_global_settings' =>
                true,
        ];

        $validated['status'] = 'draft';
        $validated['is_active'] = false;
        $validated['created_by'] = auth()->id();

        try {
            $model = DB::transaction(
                function () use ($validated) {
                    return TranslationModel::create(
                        $validated
                    );
                }
            );

        } catch (\Throwable $e) {

            Log::error('KÉLOU MODEL STORE FAILED', [
                'user_id' => auth()->id(),
                'name' => $validated['name'] ?? null,
                'message' => $e->getMessage(),
                'exception' => $e::class,
            ]);

            report($e);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Impossible de créer l’expérience de traduction. '
                    . 'Consultez les journaux KÉLOU pour le diagnostic.'
                );
        }

        return redirect()
            ->route(
                'models.show',
                $model
            )
            ->with(
                'success',
                'L’expérience de traduction a été créée avec succès.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Consultation
    |--------------------------------------------------------------------------
    */

    public function show(
        TranslationModel $model
    ): View {

        $model->load([
            'datasetVersion',
            'creator',
        ]);

        $trainingEnvironment =
            app(TrainingEnvironmentService::class)
                ->diagnose();

        $workerStatus =
            app(TrainingWorkerService::class)
                ->status();

        return view(
            'models.show',
            compact(
                'model',
                'trainingEnvironment',
                'workerStatus'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Modification
    |--------------------------------------------------------------------------
    */

    public function edit(
        TranslationModel $model
    ): View {

        if (
            in_array(
                $model->status,
                ['queued', 'training'],
                true
            )
        ) {
            abort(
                403,
                'Une expérience en attente ou en cours d’entraînement ne peut pas être modifiée.'
            );
        }

        $datasetVersions = DatasetVersion::query()
            ->latest()
            ->get();

        return view(
            'models.edit',
            compact(
                'model',
                'datasetVersions'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Mise à jour
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        TranslationModel $model
    ): RedirectResponse {

        if (
            in_array(
                $model->status,
                ['queued', 'training'],
                true
            )
        ) {
            return back()->with(
                'error',
                'Une expérience en attente ou en cours d’entraînement ne peut pas être modifiée.'
            );
        }

        $validated = $this->validateModelRequest(
            $request
        );

        $model->update(
            $validated
        );

        return redirect()
            ->route(
                'models.show',
                $model
            )
            ->with(
                'success',
                'L’expérience a été mise à jour avec succès.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Lancement de l'entraînement
    |--------------------------------------------------------------------------
    */

    public function train(
        TranslationModel $model,
        TrainingEnvironmentService $environment,
        TrainingWorkerService $worker
    ): RedirectResponse {

        /*
        |--------------------------------------------------------------------------
        | Statut
        |--------------------------------------------------------------------------
        */

        if ($model->status === 'queued') {

            return back()->with(
                'error',
                'Cette expérience est déjà placée dans la file d’attente.'
            );
        }

        if ($model->status === 'training') {

            return back()->with(
                'error',
                'Cette expérience est déjà en cours d’entraînement.'
            );
        }

        if ($model->status === 'completed') {

            return back()->with(
                'error',
                'Cette expérience est déjà terminée.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Dataset
        |--------------------------------------------------------------------------
        */

        if (! $model->dataset_version_id) {

            return back()->with(
                'error',
                'Aucun dataset n’est associé à cette expérience.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Framework
        |--------------------------------------------------------------------------
        */

        if (! $model->framework) {

            return back()->with(
                'error',
                'Aucun framework n’est défini pour cette expérience.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Architectures supportées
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
            return back()->with(
                'error',
                'Cette architecture n’est pas encore connectée au moteur d’entraînement KÉLOU.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Framework supporté
        |--------------------------------------------------------------------------
        */

        if (
            ! in_array(
                strtolower(
                    (string) $model->framework
                ),
                [
                    'pytorch',
                    'transformers',
                ],
                true
            )
        ) {
            return back()->with(
                'error',
                'Le framework sélectionné n’est pas encore supporté par le moteur KÉLOU.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Vérifications spécifiques Transformer
        |--------------------------------------------------------------------------
        */

        if (
            $model->architecture === 'transformer'
            && ! $model->num_heads
        ) {
            return back()->with(
                'error',
                'Le Transformer nécessite un nombre de têtes d’attention.'
            );
        }

        if (
            $model->architecture === 'transformer'
            && $model->embedding_dim
            && $model->num_heads
            && (
                $model->embedding_dim
                % $model->num_heads
                !== 0
            )
        ) {
            return back()->with(
                'error',
                'Pour le Transformer, la dimension d’embedding doit être divisible par le nombre de têtes d’attention.'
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
        | Vérification / démarrage du worker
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
        | Passage au statut queued
        |--------------------------------------------------------------------------
        |
        | Le statut "training" sera appliqué uniquement par
        | TrainTranslationModelJob lorsque le worker commencera
        | réellement l'exécution Python.
        |
        */

        $previousStatus =
            $model->status;

        $model->update([
            'status' => 'queued',
        ]);


        /*
        |--------------------------------------------------------------------------
        | Dispatch queue
        |--------------------------------------------------------------------------
        */

        try {

            TrainTranslationModelJob::dispatch(
                $model->id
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

            $model->update([
                'status' =>
                    in_array(
                        $previousStatus,
                        ['draft', 'failed'],
                        true
                    )
                        ? $previousStatus
                        : 'draft',
            ]);

            report($e);

            return back()->with(
                'error',
                'Impossible de placer l’entraînement dans la file d’attente.'
            );
        }


        return back()->with(
            'success',
            'L’entraînement a été placé dans la file d’attente KÉLOU. '
            . 'Le worker est actif et démarrera automatiquement le modèle.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Rapport PDF individuel
    |--------------------------------------------------------------------------
    */

    public function reportPdf(
        TranslationModel $model
    ) {
        if ($model->status !== 'completed') {
            return back()->with(
                'error',
                'Le rapport PDF est disponible uniquement pour un modèle terminé.'
            );
        }

        $model->load([
            'datasetVersion',
            'creator',
        ]);

        $dataset = $model->datasetVersion;

        $datasetSummary = [
            'id' => $dataset?->id,
            'name' => $dataset?->name,
            'seed' => $dataset?->seed ?? $model->seed,
            'total_entries' => (int) ($dataset?->total_entries ?? 0),
            'train_count' => (int) ($dataset?->train_count ?? 0),
            'validation_count' => (int) ($dataset?->validation_count ?? 0),
            'test_count' => (int) ($dataset?->test_count ?? 0),
            'train_ratio' => $dataset?->train_ratio !== null
                ? (float) $dataset->train_ratio
                : null,
            'validation_ratio' => $dataset?->validation_ratio !== null
                ? (float) $dataset->validation_ratio
                : null,
            'test_ratio' => $dataset?->test_ratio !== null
                ? (float) $dataset->test_ratio
                : null,
            'corpus_hash' => $dataset?->corpus_hash,
            'generated_at' => $dataset?->generated_at,
        ];

        $hyperparameters = is_array($model->hyperparameters)
            ? $model->hyperparameters
            : [];

        $settingsSnapshot = data_get(
            $hyperparameters,
            'settings_snapshot',
            []
        );

        $snapshot = [
            'tokenizer' => data_get(
                $settingsSnapshot,
                'tokenizer.type',
                data_get(
                    $hyperparameters,
                    'tokenizer',
                    $model->tokenizer_path
                        ? 'sentencepiece'
                        : 'word'
                )
            ),
            'source_vocab_size' => data_get(
                $settingsSnapshot,
                'tokenizer.source_vocab_size',
                data_get(
                    $hyperparameters,
                    'source_vocab_size',
                    data_get($model->metrics, 'source_vocab_size')
                )
            ),
            'target_vocab_size' => data_get(
                $settingsSnapshot,
                'tokenizer.target_vocab_size',
                data_get(
                    $hyperparameters,
                    'target_vocab_size',
                    data_get($model->metrics, 'target_vocab_size')
                )
            ),
            'max_translation_length' => data_get(
                $settingsSnapshot,
                'inference.max_translation_length',
                data_get(
                    $hyperparameters,
                    'max_translation_length',
                    80
                )
            ),
        ];

        /*
        |--------------------------------------------------------------------------
        | Architecture hybride KÉLOU
        |--------------------------------------------------------------------------
        */

        $lexiconSummary = $this->buildLexiconSummary();
        $splitAudit = $this->buildDatasetSplitAudit($dataset?->id);
        $hybridUsage = $this->buildHybridUsageSummary($model->id);
        $evaluationSummary = $this->buildEvaluationSummary($model->id);

        $hybridArchitecture = [
            'name' => 'KÉLOU Hybrid',
            'learning_component' => 'Transformer + SentencePiece',
            'inference_component' => 'Routeur hybride : lexique haute confiance + Transformer',
            'lexicon_rule' => 'Mot isolé présent dans le lexique haute confiance → traduction lexicale directe.',
            'transformer_rule' => 'Phrase, entrée complexe ou mot non couvert → Transformer actif.',
            'fallback_model_id' => $model->id,
            'fallback_model_name' => $model->name,
            'lexicon_path' => $lexiconSummary['paths']['high_confidence'] ?? null,
        ];

        $definitions = [
            [
                'term' => 'BLEU',
                'definition' =>
                    'Métrique fondée sur la précision des n-grammes entre la traduction produite et la référence. Une valeur plus élevée est préférable.',
            ],
            [
                'term' => 'chrF',
                'definition' =>
                    'Métrique calculée au niveau des caractères. Elle est particulièrement utile pour analyser des variations morphologiques et orthographiques. Une valeur plus élevée est préférable.',
            ],
            [
                'term' => 'TER',
                'definition' =>
                    'Translation Edit Rate : quantité relative de modifications nécessaires pour atteindre la référence. Une valeur plus faible est préférable.',
            ],
            [
                'term' => 'SentencePiece',
                'definition' =>
                    'Méthode de tokenisation en sous-unités qui apprend un vocabulaire à partir du corpus et permet de représenter des mots rares ou inconnus par plusieurs pièces.',
            ],
            [
                'term' => 'Lexique haute confiance',
                'definition' =>
                    'Sous-ensemble d’entrées lexicales non ambiguës retenues après filtrage automatique de qualité. Il est utilisé pour traduire directement certains mots isolés.',
            ],
            [
                'term' => 'Routeur hybride',
                'definition' =>
                    'Composant d’inférence qui choisit automatiquement entre le lexique haute confiance et le Transformer selon la nature et la couverture de l’entrée.',
            ],
            [
                'term' => 'Beam Search',
                'definition' =>
                    'Stratégie de décodage qui conserve plusieurs hypothèses de traduction à chaque étape afin de rechercher une séquence globalement plus probable.',
            ],
            [
                'term' => 'Training loss',
                'definition' =>
                    'Perte calculée sur les données d’apprentissage pendant l’optimisation du modèle.',
            ],
            [
                'term' => 'Validation loss',
                'definition' =>
                    'Perte mesurée sur les données de validation ; elle renseigne sur la capacité de généralisation.',
            ],
            [
                'term' => 'Dropout',
                'definition' =>
                    'Technique de régularisation qui désactive aléatoirement certaines unités pendant l’entraînement afin de limiter le surapprentissage.',
            ],
            [
                'term' => 'Learning rate',
                'definition' =>
                    'Amplitude des mises à jour appliquées aux paramètres du réseau durant l’apprentissage.',
            ],
        ];

        $interpretation = [];

        if ($model->bleu_score !== null) {
            $interpretation[] =
                'Le Transformer obtient un BLEU de '
                . number_format((float) $model->bleu_score, 4, '.', '')
                . '.';
        }

        if ($model->chrf_score !== null) {
            $interpretation[] =
                'Le score chrF du Transformer atteint '
                . number_format((float) $model->chrf_score, 4, '.', '')
                . '.';
        }

        if ($model->ter_score !== null) {
            $interpretation[] =
                'Le TER du Transformer est de '
                . number_format((float) $model->ter_score, 4, '.', '')
                . ' ; pour cette métrique, une valeur plus faible est préférable.';
        }

        if (
            $model->training_loss !== null
            && $model->validation_loss !== null
        ) {
            $interpretation[] =
                'La training loss est de '
                . number_format((float) $model->training_loss, 6, '.', '')
                . ' et la validation loss de '
                . number_format((float) $model->validation_loss, 6, '.', '')
                . '.';
        }

        if ($lexiconSummary['available']) {
            $interpretation[] =
                'Le lexique courant contient '
                . number_format((int) $lexiconSummary['high_confidence_count'], 0, ',', ' ')
                . ' entrées haute confiance sur '
                . number_format((int) $lexiconSummary['unambiguous_count'], 0, ',', ' ')
                . ' entrées lexicales non ambiguës, soit '
                . number_format((float) $lexiconSummary['high_confidence_pct'], 2, ',', ' ')
                . ' %.';
        }

        if ($splitAudit['available']) {
            $interpretation[] = $splitAudit['leaking_source_groups'] === 0
                ? 'L’audit des splits ne détecte aucune source normalisée présente dans plusieurs partitions : la séparation est group-aware au niveau de la source.'
                : 'L’audit des splits détecte '
                    . $splitAudit['leaking_source_groups']
                    . ' groupes de sources présents dans plusieurs partitions ; cette fuite doit être examinée.';
        }

        $totalParameters = data_get(
            $model->metrics,
            'total_parameters'
        );

        $generatedAt = now();

        $pdf = Pdf::loadView(
            'models.report-pdf',
            compact(
                'model',
                'datasetSummary',
                'snapshot',
                'definitions',
                'interpretation',
                'totalParameters',
                'generatedAt',
                'lexiconSummary',
                'splitAudit',
                'hybridUsage',
                'evaluationSummary',
                'hybridArchitecture'
            )
        )
            ->setPaper(
                'a4',
                'portrait'
            );

        $safeModelName = preg_replace(
            '/[^A-Za-z0-9\-_]/',
            '_',
            $model->name
        );

        $fileName =
            'KELOU_Rapport_Hybride_Modele_'
            . $safeModelName
            . '_'
            . now()->format('Ymd_His')
            . '.pdf';

        return $pdf->download($fileName);
    }


    /*
    |--------------------------------------------------------------------------
    | Résumé dynamique du lexique KÉLOU
    |--------------------------------------------------------------------------
    */

    private function buildLexiconSummary(): array
    {
        $directory = base_path(
            'training/output/kelou_lexicon'
        );

        $paths = [
            'unambiguous' => $directory . '/lexicon_unambiguous.csv',
            'ambiguous' => $directory . '/lexicon_ambiguous.csv',
            'high_confidence' => $directory . '/lexicon_high_confidence.csv',
            'manual_review' => $directory . '/lexicon_manual_review.csv',
        ];

        $unambiguous = $this->readCsvAssoc($paths['unambiguous']);
        $ambiguous = $this->readCsvAssoc($paths['ambiguous']);
        $highConfidence = $this->readCsvAssoc($paths['high_confidence']);
        $manualReview = $this->readCsvAssoc($paths['manual_review']);

        $unambiguousCount = count($unambiguous);
        $ambiguousCount = count($ambiguous);
        $highConfidenceCount = count($highConfidence);
        $manualReviewCount = count($manualReview);
        $uniqueSources = $unambiguousCount + $ambiguousCount;

        $qualities = [];
        $totalOccurrences = 0;
        $multipleOccurrences = 0;
        $domains = [];
        $registers = [];

        foreach ($highConfidence as $row) {
            $quality = trim((string) ($row['avg_quality'] ?? ''));

            if ($quality !== '' && is_numeric($quality)) {
                $qualities[] = (float) $quality;
            }

            $occurrences = (int) ($row['occurrences'] ?? 0);
            $totalOccurrences += $occurrences;

            if ($occurrences > 1) {
                $multipleOccurrences++;
            }

            foreach ($this->splitPipeValues($row['domains'] ?? '') as $domain) {
                $domains[$domain] = ($domains[$domain] ?? 0) + 1;
            }

            foreach ($this->splitPipeValues($row['registers'] ?? '') as $register) {
                $registers[$register] = ($registers[$register] ?? 0) + 1;
            }
        }

        arsort($domains);
        arsort($registers);

        $ambiguityDistribution = [];

        foreach ($ambiguous as $row) {
            $count = (int) ($row['translation_count'] ?? 0);

            if ($count <= 0) {
                continue;
            }

            $label = $count >= 4
                ? '4_plus'
                : (string) $count;

            $ambiguityDistribution[$label] =
                ($ambiguityDistribution[$label] ?? 0) + 1;
        }

        $existingMtimes = [];

        foreach ($paths as $path) {
            if (is_file($path)) {
                $existingMtimes[] = filemtime($path);
            }
        }

        return [
            'available' => $highConfidenceCount > 0,
            'unique_sources' => $uniqueSources,
            'unambiguous_count' => $unambiguousCount,
            'ambiguous_count' => $ambiguousCount,
            'high_confidence_count' => $highConfidenceCount,
            'manual_review_count' => $manualReviewCount,
            'high_confidence_pct' => $unambiguousCount > 0
                ? 100 * $highConfidenceCount / $unambiguousCount
                : 0.0,
            'ambiguous_pct' => $uniqueSources > 0
                ? 100 * $ambiguousCount / $uniqueSources
                : 0.0,
            'manual_review_pct' => $unambiguousCount > 0
                ? 100 * $manualReviewCount / $unambiguousCount
                : 0.0,
            'avg_quality_high_confidence' => count($qualities) > 0
                ? array_sum($qualities) / count($qualities)
                : null,
            'total_occurrences_high_confidence' => $totalOccurrences,
            'multiple_occurrence_entries' => $multipleOccurrences,
            'domains' => array_slice($domains, 0, 10, true),
            'registers' => array_slice($registers, 0, 10, true),
            'ambiguity_distribution' => $ambiguityDistribution,
            'paths' => $paths,
            'snapshot_at' => count($existingMtimes) > 0
                ? date('Y-m-d H:i:s', max($existingMtimes))
                : null,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Audit Group-Aware du dataset
    |--------------------------------------------------------------------------
    */

    private function buildDatasetSplitAudit(
        ?int $datasetVersionId
    ): array {
        if (! $datasetVersionId) {
            return [
                'available' => false,
                'unique_source_groups' => 0,
                'leaking_source_groups' => 0,
                'group_aware' => null,
            ];
        }

        try {
            $rows = DB::table('dataset_split_entries as dse')
                ->join(
                    'corpus_entries as ce',
                    'ce.id',
                    '=',
                    'dse.corpus_entry_id'
                )
                ->where(
                    'dse.dataset_version_id',
                    $datasetVersionId
                )
                ->select(
                    'ce.ar_td_latin',
                    'dse.split'
                )
                ->get();

            $groups = [];

            foreach ($rows as $row) {
                $source = mb_strtolower(
                    trim(
                        preg_replace(
                            '/\s+/u',
                            ' ',
                            (string) $row->ar_td_latin
                        )
                    )
                );

                if ($source === '') {
                    continue;
                }

                $groups[$source][$row->split] = true;
            }

            $leaks = 0;

            foreach ($groups as $splits) {
                if (count($splits) > 1) {
                    $leaks++;
                }
            }

            return [
                'available' => true,
                'unique_source_groups' => count($groups),
                'leaking_source_groups' => $leaks,
                'group_aware' => $leaks === 0,
            ];

        } catch (\Throwable $e) {
            Log::warning(
                'KÉLOU PDF DATASET SPLIT AUDIT FAILED',
                [
                    'dataset_version_id' => $datasetVersionId,
                    'message' => $e->getMessage(),
                ]
            );

            return [
                'available' => false,
                'unique_source_groups' => 0,
                'leaking_source_groups' => 0,
                'group_aware' => null,
            ];
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Utilisation réelle du moteur hybride dans l'historique
    |--------------------------------------------------------------------------
    */

    private function buildHybridUsageSummary(
        int $modelId
    ): array {
        try {
            $rows = DB::table('translation_histories')
                ->where('translation_model_id', $modelId)
                ->select(
                    'architecture',
                    'metadata'
                )
                ->get();

            $lexicon = 0;
            $transformer = 0;
            $other = 0;

            foreach ($rows as $row) {
                $metadata = json_decode(
                    (string) ($row->metadata ?? ''),
                    true
                );

                $engine = is_array($metadata)
                    ? ($metadata['engine'] ?? null)
                    : null;

                if (
                    $engine === 'lexicon'
                    || $row->architecture === 'hybrid_lexicon'
                ) {
                    $lexicon++;
                    continue;
                }

                if (
                    $engine === 'transformer'
                    || $row->architecture === 'transformer'
                ) {
                    $transformer++;
                    continue;
                }

                $other++;
            }

            $total = $lexicon + $transformer + $other;

            return [
                'available' => $total > 0,
                'total' => $total,
                'lexicon' => $lexicon,
                'transformer' => $transformer,
                'other' => $other,
                'lexicon_pct' => $total > 0
                    ? 100 * $lexicon / $total
                    : 0.0,
                'transformer_pct' => $total > 0
                    ? 100 * $transformer / $total
                    : 0.0,
            ];

        } catch (\Throwable $e) {
            Log::warning(
                'KÉLOU PDF HYBRID USAGE FAILED',
                [
                    'translation_model_id' => $modelId,
                    'message' => $e->getMessage(),
                ]
            );

            return [
                'available' => false,
                'total' => 0,
                'lexicon' => 0,
                'transformer' => 0,
                'other' => 0,
                'lexicon_pct' => 0.0,
                'transformer_pct' => 0.0,
            ];
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Analyse diagnostique du fichier d'évaluation complet
    |--------------------------------------------------------------------------
    */

    private function buildEvaluationSummary(
        int $modelId
    ): array {
        $path = base_path(
            'training/output/evaluation_model_'
            . $modelId
            . '_full/evaluation.csv'
        );

        $rows = $this->readCsvAssoc($path);

        if (count($rows) === 0) {
            return [
                'available' => false,
                'path' => $path,
                'total' => 0,
                'categories' => [],
                'length_groups' => [],
            ];
        }

        $categories = [];
        $groups = [
            '1 mot' => [],
            '2–3 mots' => [],
            '4–6 mots' => [],
            '7–10 mots' => [],
            '> 10 mots' => [],
        ];

        foreach ($rows as $row) {
            $category = trim((string) ($row['category'] ?? ''));

            if ($category !== '') {
                $categories[$category] =
                    ($categories[$category] ?? 0) + 1;
            }

            $source = trim((string) ($row['source'] ?? ''));
            $wordCount = $source === ''
                ? 0
                : count(
                    preg_split(
                        '/\s+/u',
                        $source,
                        -1,
                        PREG_SPLIT_NO_EMPTY
                    )
                );

            if ($wordCount === 1) {
                $key = '1 mot';
            } elseif ($wordCount <= 3) {
                $key = '2–3 mots';
            } elseif ($wordCount <= 6) {
                $key = '4–6 mots';
            } elseif ($wordCount <= 10) {
                $key = '7–10 mots';
            } else {
                $key = '> 10 mots';
            }

            $groups[$key][] = $row;
        }

        $lengthGroups = [];

        foreach ($groups as $label => $items) {
            if (count($items) === 0) {
                continue;
            }

            $bleu = [];
            $chrf = [];
            $ter = [];
            $excellent = 0;
            $weak = 0;

            foreach ($items as $item) {
                if (is_numeric($item['bleu'] ?? null)) {
                    $bleu[] = (float) $item['bleu'];
                }

                if (is_numeric($item['chrf'] ?? null)) {
                    $chrf[] = (float) $item['chrf'];
                }

                if (is_numeric($item['ter'] ?? null)) {
                    $ter[] = (float) $item['ter'];
                }

                if (($item['category'] ?? null) === 'excellent') {
                    $excellent++;
                }

                if (($item['category'] ?? null) === 'faible') {
                    $weak++;
                }
            }

            $count = count($items);

            $lengthGroups[] = [
                'label' => $label,
                'count' => $count,
                'pct' => 100 * $count / count($rows),
                'bleu_mean' => count($bleu) > 0
                    ? array_sum($bleu) / count($bleu)
                    : null,
                'chrf_mean' => count($chrf) > 0
                    ? array_sum($chrf) / count($chrf)
                    : null,
                'ter_mean' => count($ter) > 0
                    ? array_sum($ter) / count($ter)
                    : null,
                'excellent' => $excellent,
                'weak' => $weak,
                'excellent_pct' => 100 * $excellent / $count,
                'weak_pct' => 100 * $weak / $count,
            ];
        }

        return [
            'available' => true,
            'path' => $path,
            'total' => count($rows),
            'categories' => $categories,
            'length_groups' => $lengthGroups,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Lecture CSV utilitaire
    |--------------------------------------------------------------------------
    */

    private function readCsvAssoc(
        string $path
    ): array {
        if (! is_file($path)) {
            return [];
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            return [];
        }

        try {
            $header = fgetcsv($handle);

            if (! is_array($header)) {
                return [];
            }

            $header = array_map(
                static function ($value) {
                    return preg_replace(
                        '/^\xEF\xBB\xBF/',
                        '',
                        trim((string) $value)
                    );
                },
                $header
            );

            $rows = [];

            while (($values = fgetcsv($handle)) !== false) {
                if (count($values) !== count($header)) {
                    continue;
                }

                $row = array_combine($header, $values);

                if (is_array($row)) {
                    $rows[] = $row;
                }
            }

            return $rows;

        } finally {
            fclose($handle);
        }
    }


    private function splitPipeValues(
        ?string $value
    ): array {
        $parts = preg_split(
            '/\s*\|\s*/u',
            trim((string) $value),
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        return array_values(
            array_unique(
                array_filter(
                    array_map(
                        static fn ($item) => trim((string) $item),
                        $parts ?: []
                    ),
                    static fn ($item) => $item !== ''
                )
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Activation
    |--------------------------------------------------------------------------
    */

    public function activate(
        TranslationModel $model
    ): RedirectResponse {

        if ($model->status !== 'completed') {
            return back()->with(
                'error',
                'Seul un modèle terminé peut être défini comme modèle actif.'
            );
        }


        DB::transaction(
            function () use ($model) {

                TranslationModel::query()
                    ->where(
                        'is_active',
                        true
                    )
                    ->update([
                        'is_active' => false,
                    ]);


                $model->update([
                    'is_active' => true,
                ]);
            }
        );


        return back()->with(
            'success',
            'Le modèle KÉLOU actif a été mis à jour.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Validation commune Create / Update
    |--------------------------------------------------------------------------
    */

    private function validateModelRequest(
        Request $request
    ): array {

        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'version' => [
                'nullable',
                'string',
                'max:100',
            ],

            'architecture' => [
                'required',
                'string',
                'max:100',
                'in:seq2seq_lstm,seq2seq_attention,transformer,mbart,nllb,other',
            ],

            'framework' => [
                'nullable',
                'string',
                'max:100',
                'in:pytorch,tensorflow,transformers',
            ],

            'dataset_version_id' => [
                'nullable',
                'integer',
                'exists:dataset_versions,id',
            ],

            'source_language' => [
                'required',
                'string',
                'max:50',
            ],

            'target_language' => [
                'required',
                'string',
                'max:50',
            ],

            'epochs' => [
                'nullable',
                'integer',
                'min:1',
                'max:1000',
            ],

            'batch_size' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'learning_rate' => [
                'nullable',
                'numeric',
                'gt:0',
            ],

            'embedding_dim' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'hidden_dim' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'num_layers' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'num_heads' => [
                'nullable',
                'integer',
                'min:1',
            ],

            'dropout' => [
                'nullable',
                'numeric',
                'min:0',
                'max:1',
            ],

            'seed' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Valeurs par défaut des nouvelles expériences
    |--------------------------------------------------------------------------
    */

    private function experimentDefaults(): array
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
            ],
        ];
    }

}