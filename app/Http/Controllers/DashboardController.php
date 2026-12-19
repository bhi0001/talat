<?php

namespace App\Http\Controllers;

use App\Models\ApplicationSetting;
use App\Models\CorpusEntry;
use App\Models\CorpusImport;
use App\Models\CorpusValidation;
use App\Models\DatasetVersion;
use App\Models\ExperimentalCampaign;
use App\Models\TranslationHistory;
use App\Models\TranslationModel;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        /*
        |--------------------------------------------------------------------------
        | Corpus principal
        |--------------------------------------------------------------------------
        */

        $totalEntries = CorpusEntry::count();

        $validatedEntries = CorpusEntry::where(
            'status',
            'validated'
        )->count();

        $pendingEntries = CorpusEntry::where(
            'status',
            'pending'
        )->count();

        $rejectedEntries = CorpusEntry::where(
            'status',
            'rejected'
        )->count();

        $qualityAverage = CorpusEntry::whereNotNull(
            'quality_score'
        )->avg(
            'quality_score'
        );


        /*
        |--------------------------------------------------------------------------
        | Pourcentages du corpus
        |--------------------------------------------------------------------------
        */

        $validatedPercentage = $totalEntries > 0
            ? round(
                (
                    $validatedEntries
                    / $totalEntries
                ) * 100,
                1
            )
            : 0;

        $pendingPercentage = $totalEntries > 0
            ? round(
                (
                    $pendingEntries
                    / $totalEntries
                ) * 100,
                1
            )
            : 0;

        $rejectedPercentage = $totalEntries > 0
            ? round(
                (
                    $rejectedEntries
                    / $totalEntries
                ) * 100,
                1
            )
            : 0;


        /*
        |--------------------------------------------------------------------------
        | Répartition par domaine
        |--------------------------------------------------------------------------
        */

        $domains = CorpusEntry::query()
            ->selectRaw(
                'domain, COUNT(*) AS total'
            )
            ->groupBy(
                'domain'
            )
            ->orderByDesc(
                'total'
            )
            ->get();


        $maxDomain = (
            $domains->max('total')
            ?: 1
        );


        $domains = $domains->map(
            function ($domain)
            use ($maxDomain) {

                $domain->bar_percentage = round(
                    (
                        $domain->total
                        / $maxDomain
                    ) * 100,
                    1
                );

                return $domain;
            }
        );


        /*
        |--------------------------------------------------------------------------
        | Validation scientifique
        |--------------------------------------------------------------------------
        */

        $validationActions =
            CorpusValidation::count();

        $validatedThroughKelou =
            CorpusValidation::where(
                'decision',
                'validated'
            )->count();

        $rejectedThroughKelou =
            CorpusValidation::where(
                'decision',
                'rejected'
            )->count();

        $pendingThroughKelou =
            CorpusValidation::where(
                'decision',
                'pending'
            )->count();


        /*
        |--------------------------------------------------------------------------
        | Activité récente
        |--------------------------------------------------------------------------
        */

        $recentValidations =
            CorpusValidation::query()
                ->with([
                    'user',
                    'corpusEntry',
                ])
                ->latest()
                ->take(8)
                ->get();


        $recentImports =
            CorpusImport::query()
                ->latest()
                ->take(5)
                ->get();


        /*
        |--------------------------------------------------------------------------
        | Modèle KÉLOU actif
        |--------------------------------------------------------------------------
        */

        $activeModel =
            TranslationModel::query()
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


        /*
        |--------------------------------------------------------------------------
        | Dernière version du Dataset
        |--------------------------------------------------------------------------
        */

        $latestDataset =
            DatasetVersion::query()
                ->latest('id')
                ->first();


        /*
        |--------------------------------------------------------------------------
        | Paramètres Dataset
        |--------------------------------------------------------------------------
        */

        $datasetSettings = [
            'train_ratio' =>
                (float)
                ApplicationSetting::getValue(
                    'dataset.train_ratio',
                    0.80
                ),

            'validation_ratio' =>
                (float)
                ApplicationSetting::getValue(
                    'dataset.validation_ratio',
                    0.10
                ),

            'test_ratio' =>
                (float)
                ApplicationSetting::getValue(
                    'dataset.test_ratio',
                    0.10
                ),

            'seed' =>
                (int)
                ApplicationSetting::getValue(
                    'dataset.seed',
                    2026
                ),
        ];


        /*
        |--------------------------------------------------------------------------
        | Paramètres de tokenisation
        |--------------------------------------------------------------------------
        */

        $tokenizerSettings = [
            'type' =>
                ApplicationSetting::getValue(
                    'tokenizer.type',
                    'sentencepiece'
                ),

            'source_vocab_size' =>
                (int)
                ApplicationSetting::getValue(
                    'tokenizer.source_vocab_size',
                    2000
                ),

            'target_vocab_size' =>
                (int)
                ApplicationSetting::getValue(
                    'tokenizer.target_vocab_size',
                    2000
                ),
        ];


        /*
        |--------------------------------------------------------------------------
        | Paramètres d'entraînement
        |--------------------------------------------------------------------------
        */

        $trainingSettings = [
            'epochs' =>
                (int)
                ApplicationSetting::getValue(
                    'training.epochs',
                    20
                ),

            'batch_size' =>
                (int)
                ApplicationSetting::getValue(
                    'training.batch_size',
                    32
                ),

            'learning_rate' =>
                (float)
                ApplicationSetting::getValue(
                    'training.learning_rate',
                    0.0001
                ),

            'embedding_dim' =>
                (int)
                ApplicationSetting::getValue(
                    'training.embedding_dim',
                    256
                ),

            'hidden_dim' =>
                (int)
                ApplicationSetting::getValue(
                    'training.hidden_dim',
                    1024
                ),

            'num_layers' =>
                (int)
                ApplicationSetting::getValue(
                    'training.num_layers',
                    2
                ),

            'num_heads' =>
                (int)
                ApplicationSetting::getValue(
                    'training.num_heads',
                    8
                ),

            'dropout' =>
                (float)
                ApplicationSetting::getValue(
                    'training.dropout',
                    0.1
                ),
        ];


        /*
        |--------------------------------------------------------------------------
        | Paramètres d'inférence
        |--------------------------------------------------------------------------
        */

        $inferenceSettings = [
            'decoding' =>
                ApplicationSetting::getValue(
                    'inference.decoding',
                    'beam'
                ),

            'beam_size' =>
                (int)
                ApplicationSetting::getValue(
                    'inference.beam_size',
                    5
                ),

            'length_penalty' =>
                (float)
                ApplicationSetting::getValue(
                    'inference.length_penalty',
                    0.8
                ),

            'no_repeat_ngram_size' =>
                (int)
                ApplicationSetting::getValue(
                    'inference.no_repeat_ngram_size',
                    3
                ),

            'max_translation_length' =>
                (int)
                ApplicationSetting::getValue(
                    'inference.max_translation_length',
                    80
                ),
        ];


        /*
        |--------------------------------------------------------------------------
        | Intelligence artificielle
        |--------------------------------------------------------------------------
        */

        $modelCount =
            TranslationModel::count();

        $completedModels =
            TranslationModel::where(
                'status',
                'completed'
            )->count();

        $campaignCount =
            ExperimentalCampaign::count();

        $translationCount =
            TranslationHistory::count();


        /*
        |--------------------------------------------------------------------------
        | Campagnes récentes
        |--------------------------------------------------------------------------
        */

        $recentCampaigns =
            ExperimentalCampaign::query()
                ->withCount(
                    'translationModels'
                )
                ->latest('id')
                ->take(5)
                ->get();


        /*
        |--------------------------------------------------------------------------
        | Dernières traductions de l'utilisateur
        |--------------------------------------------------------------------------
        */

        $recentTranslations =
            TranslationHistory::query()
                ->with([
                    'translationModel:id,name',
                ])
                ->where(
                    'user_id',
                    auth()->id()
                )
                ->latest('id')
                ->take(5)
                ->get();


        return view(
            'dashboard',
            compact(
                'totalEntries',
                'validatedEntries',
                'pendingEntries',
                'rejectedEntries',
                'qualityAverage',

                'validatedPercentage',
                'pendingPercentage',
                'rejectedPercentage',

                'domains',

                'validationActions',
                'validatedThroughKelou',
                'rejectedThroughKelou',
                'pendingThroughKelou',

                'recentValidations',
                'recentImports',

                'activeModel',
                'latestDataset',

                'datasetSettings',
                'tokenizerSettings',
                'trainingSettings',
                'inferenceSettings',

                'modelCount',
                'completedModels',
                'campaignCount',
                'translationCount',

                'recentCampaigns',
                'recentTranslations'
            )
        );
    }
}