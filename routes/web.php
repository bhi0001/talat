<?php

use App\Http\Controllers\TranslationHistoryController;
use App\Http\Controllers\TranslationController;
use App\Http\Controllers\TranslationModelController;
use App\Http\Controllers\ModelComparisonController;
use App\Http\Controllers\ExperimentalCampaignController;
use App\Http\Controllers\HybridCampaignController;
use App\Http\Controllers\VoiceTranscriptionController;
use App\Http\Controllers\CorpusBulkController;
use App\Http\Controllers\CorpusController;
use App\Http\Controllers\CorpusEnrichmentController;
use App\Http\Controllers\CorpusExportController;
use App\Http\Controllers\CorpusImportController;
use App\Http\Controllers\CorpusValidationController;
use App\Http\Controllers\CorpusSubmissionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatasetIntegrityController;
use App\Http\Controllers\DatasetPreparationController;
use App\Http\Controllers\PreprocessingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\ValidationWorkspaceController;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| Page d'accueil
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
})->name('home');


/*
|--------------------------------------------------------------------------
| Routes authentifiées et vérifiées
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
])->group(function () {


    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/dashboard',
        [DashboardController::class, 'index']
    )->name('dashboard');


    /*
    |--------------------------------------------------------------------------
    | Module de traduction KÉLOU
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/translate',
        [TranslationController::class, 'index']
    )->name('translate.index');

    Route::post(
        '/translate',
        [TranslationController::class, 'translate']
    )->name('translate.store');


    /*
    |--------------------------------------------------------------------------
    | Historique des traductions
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/translate/history',
        [
            TranslationHistoryController::class,
            'index',
        ]
    )->name('translate.history');


    /*
    |--------------------------------------------------------------------------
    | Feedback sur une traduction
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/translate/history/{translationHistory}/feedback',
        [
            TranslationHistoryController::class,
            'feedback',
        ]
    )->name('translate.feedback');


    /*
    |--------------------------------------------------------------------------
    | Statistiques
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/statistics',
        [StatisticsController::class, 'index']
    )->name('statistics.index');


    /*
    |--------------------------------------------------------------------------
    | Espace de validation scientifique
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/validation',
        [ValidationWorkspaceController::class, 'index']
    )->name('validation.index');


    /*
    |--------------------------------------------------------------------------
    | Renforcement du corpus
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/enrichment',
        [CorpusEnrichmentController::class, 'index']
    )->name('enrichment.index');


    /*
    |--------------------------------------------------------------------------
    | Renforcement - Sources
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/enrichment/sources',
        [CorpusEnrichmentController::class, 'sources']
    )->name('enrichment.sources');

    Route::post(
        '/enrichment/sources',
        [CorpusEnrichmentController::class, 'storeSource']
    )->name('enrichment.sources.store');


    /*
    |--------------------------------------------------------------------------
    | Renforcement - Import manuel
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/enrichment/import',
        [CorpusEnrichmentController::class, 'import']
    )->name('enrichment.import');

    Route::post(
        '/enrichment/import',
        [CorpusEnrichmentController::class, 'storeImport']
    )->name('enrichment.import.store');


    /*
    |--------------------------------------------------------------------------
    | Renforcement - Import CSV
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/enrichment/import/csv',
        [CorpusEnrichmentController::class, 'csvImportForm']
    )->name('enrichment.import.csv');

    Route::post(
        '/enrichment/import/csv',
        [CorpusEnrichmentController::class, 'storeCsvImport']
    )->name('enrichment.import.csv.store');


    /*
    |--------------------------------------------------------------------------
    | Renforcement - Collecte vocale
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/enrichment/voice/transcribe',
        [VoiceTranscriptionController::class, 'transcribe']
    )->name('enrichment.voice.transcribe');

    Route::get(
        '/enrichment/voice',
        [CorpusEnrichmentController::class, 'voice']
    )->name('enrichment.voice');

    Route::post(
        '/enrichment/voice',
        [CorpusEnrichmentController::class, 'storeVoice']
    )->name('enrichment.voice.store');


    /*
    |--------------------------------------------------------------------------
    | Renforcement - Candidats
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/enrichment/candidates',
        [CorpusEnrichmentController::class, 'candidates']
    )->name('enrichment.candidates');


    /*
    |--------------------------------------------------------------------------
    | Renforcement - Validation individuelle
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/enrichment/candidates/{candidate}/validate',
        [CorpusEnrichmentController::class, 'validateCandidate']
    )->name('enrichment.candidates.validate');


    /*
    |--------------------------------------------------------------------------
    | Renforcement - Rejet individuel
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/enrichment/candidates/{candidate}/reject',
        [CorpusEnrichmentController::class, 'rejectCandidate']
    )->name('enrichment.candidates.reject');


    /*
    |--------------------------------------------------------------------------
    | Renforcement - Actions en masse
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/enrichment/candidates/bulk-validate',
        [CorpusEnrichmentController::class, 'bulkValidateCandidates']
    )->name('enrichment.candidates.bulk.validate');

    Route::post(
        '/enrichment/candidates/bulk-reject',
        [CorpusEnrichmentController::class, 'bulkRejectCandidates']
    )->name('enrichment.candidates.bulk.reject');

    Route::post(
        '/enrichment/candidates/bulk-pending',
        [CorpusEnrichmentController::class, 'bulkPendingCandidates']
    )->name('enrichment.candidates.bulk.pending');


    /*
    |--------------------------------------------------------------------------
    | Alimentation graphique du corpus KÉLOU
    |--------------------------------------------------------------------------
    |
    | Les nouvelles données saisies depuis l'interface passent d'abord
    | dans corpus_submissions.
    |
    | Elles ne sont donc pas injectées directement dans le corpus officiel
    | ni dans un dataset d'entraînement.
    |
    */

    Route::prefix('corpus-submissions')
        ->name('corpus-submissions.')
        ->controller(CorpusSubmissionController::class)
        ->group(function () {

            /*
            |--------------------------------------------------------------
            | Liste des propositions
            |--------------------------------------------------------------
            */

            Route::get(
                '/',
                'index'
            )->name('index');


            /*
            |--------------------------------------------------------------
            | Formulaire de saisie
            |--------------------------------------------------------------
            */

            Route::get(
                '/create',
                'create'
            )->name('create');


            /*
            |--------------------------------------------------------------
            | Enregistrement d'une proposition
            |--------------------------------------------------------------
            */

            Route::post(
                '/',
                'store'
            )->name('store');


            /*
            |--------------------------------------------------------------
            | Consultation d'une proposition
            |--------------------------------------------------------------
            */

            Route::get(
                '/{corpusSubmission}',
                'show'
            )->name('show');


            /*
            |--------------------------------------------------------------
            | Validation scientifique d'une proposition
            |--------------------------------------------------------------
            */

            Route::post(
                '/{corpusSubmission}/validate',
                'validateSubmission'
            )->name('validate');


            /*
            |--------------------------------------------------------------
            | Rejet d'une proposition
            |--------------------------------------------------------------
            */

            Route::post(
                '/{corpusSubmission}/reject',
                'reject'
            )->name('reject');


            /*
            |--------------------------------------------------------------
            | Résolution scientifique des conflits de traduction
            |--------------------------------------------------------------
            |
            | Un conflit de source peut correspondre à une véritable
            | variante linguistique. La décision doit être explicite,
            | humaine et entièrement traçable.
            |
            */

            Route::post(
                '/{corpusSubmission}/conflict/accept-variant',
                'acceptConflictAsVariant'
            )->name('conflict.accept-variant');

            Route::post(
                '/{corpusSubmission}/conflict/reject',
                'rejectConflict'
            )->name('conflict.reject');

            Route::post(
                '/{corpusSubmission}/conflict/reset',
                'resetConflictResolution'
            )->name('conflict.reset');


            /*
            |--------------------------------------------------------------
            | Remise en attente d'une proposition
            |--------------------------------------------------------------
            */

            Route::post(
                '/{corpusSubmission}/pending',
                'pending'
            )->name('pending');


            /*
            |--------------------------------------------------------------
            | Import contrôlé dans le corpus officiel
            |--------------------------------------------------------------
            |
            | Cette route délègue l'import au contrôleur, qui s'appuie
            | sur CorpusSubmissionImportService pour appliquer toutes
            | les protections scientifiques et métier.
            |
            */

            Route::post(
                '/{corpusSubmission}/import',
                'import'
            )->name('import');
        });


    /*
    |--------------------------------------------------------------------------
    | Préparation des datasets ML
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/datasets',
        [DatasetPreparationController::class, 'index']
    )->name('datasets.index');

    Route::post(
        '/datasets/generate',
        [DatasetPreparationController::class, 'generate']
    )->name('datasets.generate');

    Route::get(
        '/datasets/preview',
        [DatasetPreparationController::class, 'preview']
    )->name('datasets.preview');


    /*
    |--------------------------------------------------------------------------
    | Intégrité d'une version du dataset
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/datasets/{version}/integrity',
        [DatasetIntegrityController::class, 'show']
    )->name('datasets.integrity');


    /*
    |--------------------------------------------------------------------------
    | Export des datasets
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/datasets/{version}/export/{split}/csv',
        [DatasetPreparationController::class, 'exportCsv']
    )->name('datasets.export.csv');

    Route::get(
        '/datasets/{version}/export/{split}/json',
        [DatasetPreparationController::class, 'exportJson']
    )->name('datasets.export.json');


    /*
    |--------------------------------------------------------------------------
    | Prétraitement NLP
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/preprocessing',
        [PreprocessingController::class, 'index']
    )->name('preprocessing.index');

    Route::post(
        '/preprocessing',
        [PreprocessingController::class, 'store']
    )->name('preprocessing.store');

    Route::get(
        '/preprocessing/{run}',
        [PreprocessingController::class, 'show']
    )->name('preprocessing.show');


    /*
    |--------------------------------------------------------------------------
    | Corpus - Liste principale
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/corpus',
        [CorpusController::class, 'index']
    )->name('corpus.index');


    /*
    |--------------------------------------------------------------------------
    | Corpus - Importation CSV
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/corpus/import',
        [CorpusImportController::class, 'create']
    )->name('corpus.import.create');

    Route::post(
        '/corpus/import',
        [CorpusImportController::class, 'store']
    )->name('corpus.import.store');


    /*
    |--------------------------------------------------------------------------
    | Corpus - Actions de masse
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/corpus/bulk-action',
        [CorpusBulkController::class, 'action']
    )->name('corpus.bulk.action');


    /*
    |--------------------------------------------------------------------------
    | Corpus - Export filtré
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/corpus/export/csv',
        [CorpusExportController::class, 'csv']
    )->name('corpus.export.csv');

    Route::get(
        '/corpus/export/json',
        [CorpusExportController::class, 'json']
    )->name('corpus.export.json');


    /*
    |--------------------------------------------------------------------------
    | Corpus - Consultation et modification
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/corpus/{corpus}',
        [CorpusController::class, 'show']
    )->name('corpus.show');

    Route::get(
        '/corpus/{corpus}/edit',
        [CorpusController::class, 'edit']
    )->name('corpus.edit');

    Route::patch(
        '/corpus/{corpus}',
        [CorpusController::class, 'update']
    )->name('corpus.update');


    /*
    |--------------------------------------------------------------------------
    | Corpus - Workflow de validation scientifique
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/corpus/{corpus}/validate',
        [CorpusValidationController::class, 'validateEntry']
    )->name('corpus.validate');

    Route::post(
        '/corpus/{corpus}/reject',
        [CorpusValidationController::class, 'reject']
    )->name('corpus.reject');

    Route::post(
        '/corpus/{corpus}/pending',
        [CorpusValidationController::class, 'pending']
    )->name('corpus.pending');


    /*
    |--------------------------------------------------------------------------
    | Campagnes expérimentales
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/campaigns',
        [ExperimentalCampaignController::class, 'index']
    )->name('campaigns.index');

    Route::get(
        '/campaigns/create',
        [ExperimentalCampaignController::class, 'create']
    )->name('campaigns.create');

    Route::post(
        '/campaigns',
        [ExperimentalCampaignController::class, 'store']
    )->name('campaigns.store');

    Route::post(
        '/campaigns/{campaign}/run',
        [ExperimentalCampaignController::class, 'run']
    )->name('campaigns.run');

    Route::get(
        '/campaigns/{campaign}/comparison',
        [ExperimentalCampaignController::class, 'comparison']
    )->name('campaigns.comparison');

    Route::get(
        '/campaigns/{campaign}/report',
        [ExperimentalCampaignController::class, 'report']
    )->name('campaigns.report');

    Route::get(
        '/campaigns/{campaign}/report/pdf',
        [ExperimentalCampaignController::class, 'reportPdf']
    )->name('campaigns.report.pdf');


    /*
    |--------------------------------------------------------------------------
    | Campagnes hybrides KÉLOU (Transformer + H1 à H4)
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/hybrid-campaigns',
        [HybridCampaignController::class, 'index']
    )->name('hybrid-campaigns.index');

    Route::get(
        '/hybrid-campaigns/{campaign}',
        [HybridCampaignController::class, 'show']
    )->name('hybrid-campaigns.show');

    /*
    |--------------------------------------------------------------------------
    | Rapport scientifique hybride HTML
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/hybrid-campaigns/{campaign}/report',
        [HybridCampaignController::class, 'report']
    )->name('hybrid-campaigns.report');

    /*
    |--------------------------------------------------------------------------
    | Rapport scientifique hybride PDF
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/hybrid-campaigns/{campaign}/report/pdf',
        [HybridCampaignController::class, 'reportPdf']
    )->name('hybrid-campaigns.report.pdf');


    /*
    |--------------------------------------------------------------------------
    | Modèles de traduction
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/models',
        [TranslationModelController::class, 'index']
    )->name('models.index');


    /*
    |--------------------------------------------------------------------------
    | Nouvelle expérience
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/models/create',
        [TranslationModelController::class, 'create']
    )->name('models.create');


    /*
    |--------------------------------------------------------------------------
    | Comparaison scientifique globale
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/models/comparison',
        [ModelComparisonController::class, 'index']
    )->name('models.comparison');


    /*
    |--------------------------------------------------------------------------
    | Enregistrement d'une expérience
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/models',
        [TranslationModelController::class, 'store']
    )->name('models.store');


    /*
    |--------------------------------------------------------------------------
    | Modification d'un modèle
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/models/{model}/edit',
        [TranslationModelController::class, 'edit']
    )->name('models.edit');

    Route::patch(
        '/models/{model}',
        [TranslationModelController::class, 'update']
    )->name('models.update');


    /*
    |--------------------------------------------------------------------------
    | Entraînement d'un modèle
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/models/{model}/train',
        [TranslationModelController::class, 'train']
    )->name('models.train');


    /*
    |--------------------------------------------------------------------------
    | Rapport PDF individuel
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/models/{model}/report/pdf',
        [TranslationModelController::class, 'reportPdf']
    )->name('models.report.pdf');


    /*
    |--------------------------------------------------------------------------
    | Activation d'un modèle
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/models/{model}/activate',
        [TranslationModelController::class, 'activate']
    )->name('models.activate');


    /*
    |--------------------------------------------------------------------------
    | Consultation d'un modèle
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/models/{model}',
        [TranslationModelController::class, 'show']
    )->name('models.show');


    /*
    |--------------------------------------------------------------------------
    | Paramètres KÉLOU
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/settings',
        [SettingsController::class, 'index']
    )->name('settings.index');

    Route::patch(
        '/settings',
        [SettingsController::class, 'update']
    )->name('settings.update');


    /*
    |--------------------------------------------------------------------------
    | Profil utilisateur
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/profile',
        [ProfileController::class, 'edit']
    )->name('profile.edit');

    Route::patch(
        '/profile',
        [ProfileController::class, 'update']
    )->name('profile.update');

    Route::delete(
        '/profile',
        [ProfileController::class, 'destroy']
    )->name('profile.destroy');
});


/*
|--------------------------------------------------------------------------
| Routes d'authentification Laravel Breeze
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';