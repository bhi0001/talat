<?php

namespace App\Jobs;

use App\Models\HybridCampaign;
use App\Models\HybridCampaignResult;
use App\Services\HybridEvaluationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class RunHybridCampaignJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 7500;

    public int $tries = 1;

    public bool $failOnTimeout = true;

    public function __construct(
        public int $campaignId
    ) {
    }

    public function handle(
        HybridEvaluationService $service
    ): void {
        $campaign = HybridCampaign::findOrFail(
            $this->campaignId
        );

        if ($campaign->status !== 'draft') {
            throw new RuntimeException(
                "La campagne {$campaign->id} "
                . "n'est pas à l'état draft."
            );
        }

        $this->validateCampaign($campaign);

        $campaign->update([
            'status' => 'running',
            'started_at' => now(),
            'error_message' => null,
        ]);

        try {
            $result = $service->evaluate($campaign);

            $payload = $result['metrics'];

            DB::transaction(function () use (
                $campaign,
                $payload,
                $result
            ) {
                foreach (
                    ['Transformer', 'H1', 'H2', 'H3', 'H4']
                    as $configuration
                ) {
                    $metrics = $payload['metrics'][
                        $configuration
                    ];

                    HybridCampaignResult::updateOrCreate(
                        [
                            'hybrid_campaign_id' =>
                                $campaign->id,
                            'configuration' =>
                                $configuration,
                        ],
                        [
                            'bleu_score' =>
                                $metrics['bleu'],
                            'chrf_score' =>
                                $metrics['chrf'],
                            'ter_score' =>
                                $metrics['ter'],
                            'exact_matches' =>
                                $metrics['exact_matches'],
                            'exact_match_percent' =>
                                $metrics['exact_match_percent'],
                            'lexicon_entries' =>
                                $metrics['lexicon_entries']
                                    ?? null,
                            'matched_sentences' =>
                                $metrics['matched_sentences']
                                    ?? null,
                            'fallback_sentences' =>
                                $metrics['fallback_sentences']
                                    ?? null,
                            'coverage_percent' =>
                                $metrics['coverage_percent']
                                    ?? null,
                            'metrics' => $metrics,
                        ]
                    );
                }

                $campaign->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                    'output_directory' =>
                        $result['output_directory'],
                    'checkpoint_sha256' =>
                        $payload['checkpoint_sha256'],
                    'evaluation_csv_sha256' =>
                        $payload['validation_sha256'],
                    'protocol_snapshot' => $payload,
                    'error_message' => null,
                ]);
            });

        } catch (Throwable $exception) {
            $campaign->update([
                'status' => 'failed',
                'completed_at' => now(),
                'error_message' =>
                    mb_substr(
                        $exception->getMessage(),
                        0,
                        5000
                    ),
            ]);

            throw $exception;
        }
    }

    private function validateCampaign(
        HybridCampaign $campaign
    ): void {
        if ((int) $campaign->dataset_version_id !== 7) {
            throw new RuntimeException(
                'Cette première intégration '
                . 'accepte uniquement KÉLOU-V7.'
            );
        }

        if ((int) $campaign->translation_model_id !== 33) {
            throw new RuntimeException(
                'Le modèle attendu est '
                . 'KÉLOU Transformer V7 (ID 33).'
            );
        }

        if ($campaign->evaluation_split !== 'validation') {
            throw new RuntimeException(
                'Seule la partition validation '
                . 'est autorisée.'
            );
        }

        if (!in_array(
            $campaign->decoding,
            ['greedy', 'beam'],
            true
        )) {
            throw new RuntimeException(
                'Méthode de décodage invalide.'
            );
        }

        if ($campaign->beam_size < 1 ||
            $campaign->max_length < 1) {
            throw new RuntimeException(
                'Paramètres de décodage invalides.'
            );
        }

        $checkpoint = base_path(
            'training/output/kelou_transformer_v7/best_model.pt'
        );

        $expectedHash =
            'a9d3ba035932bd100af3d134bdb82c744e99f4129df44a8b73aaaeb5f401c1bf';

        if (!is_file($checkpoint) ||
            hash_file('sha256', $checkpoint) !== $expectedHash) {
            throw new RuntimeException(
                'Le checkpoint V7 ne correspond '
                . 'pas au checkpoint validé.'
            );
        }

        $expectedValidationHash =
            'cf6b87ec29b23afdb354f0e3d2ccfd6a164f2d760d47601581d12958f4a5e284';

        $csv = $campaign->evaluation_csv_path;

        if (!str_starts_with($csv, '/')) {
            $csv = base_path($csv);
        }

        if (!is_file($csv) ||
            hash_file('sha256', $csv) !== $expectedValidationHash) {
            throw new RuntimeException(
                'Le CSV de validation ne correspond '
                . 'pas au corpus V7 validé.'
            );
        }
    }
}