<?php

namespace App\Services;

use App\Models\HybridCampaign;
use RuntimeException;
use Symfony\Component\Process\Process;

class HybridEvaluationService
{
    public function evaluate(HybridCampaign $campaign): array
    {
        $projectRoot = base_path();

        $python = $projectRoot
            . '/training/.venv/bin/python';

        $script = 'training.evaluate_hybrid_v7';

        $modelDirectory = $this->absolutePath(
            $campaign->checkpoint_path
        );

        if (is_file($modelDirectory)) {
            $modelDirectory = dirname($modelDirectory);
        }

        $evaluationCsv = $this->absolutePath(
            $campaign->evaluation_csv_path
        );

        $lexiconDirectory = $this->absolutePath(
            $campaign->lexicon_directory
        );

        $outputDirectory = storage_path(
            'app/hybrid_campaigns/' . $campaign->id
        );

        if (!is_file($python)) {
            throw new RuntimeException(
                "Interpréteur Python introuvable : {$python}"
            );
        }

        if (!is_file($evaluationCsv)) {
            throw new RuntimeException(
                "Dataset introuvable : {$evaluationCsv}"
            );
        }

        if (!is_file(
            $modelDirectory . '/best_model.pt'
        )) {
            throw new RuntimeException(
                "Checkpoint Transformer introuvable."
            );
        }

        foreach (['h1', 'h2', 'h3', 'h4'] as $variant) {
            $lexiconFile = $lexiconDirectory
                . "/lexicon_{$variant}.csv";

            if (!is_file($lexiconFile)) {
                throw new RuntimeException(
                    "Lexique introuvable : {$lexiconFile}"
                );
            }
        }

        if ($campaign->evaluation_split !== 'validation') {
            throw new RuntimeException(
                "Ce moteur prend uniquement en charge "
                . "la validation V7."
            );
        }

        if (file_exists($outputDirectory)) {
            throw new RuntimeException(
                "Le répertoire de résultats existe déjà : "
                . $outputDirectory
            );
        }

        $command = [
            $python,
            '-m',
            $script,
            '--validation-csv',
            $evaluationCsv,
            '--model-dir',
            $modelDirectory,
            '--lexicon-dir',
            $lexiconDirectory,
            '--output-dir',
            $outputDirectory,
            '--decoding',
            $campaign->decoding,
            '--beam-size',
            (string) $campaign->beam_size,
            '--max-length',
            (string) $campaign->max_length,
        ];

        $process = new Process(
            $command,
            $projectRoot
        );

        // Prévoir une durée suffisante pour l'inférence CPU.
        $process->setTimeout(7200);
        $process->setIdleTimeout(null);

        $process->run();

        if (!$process->isSuccessful()) {
            throw new RuntimeException(
                "Échec de l'évaluation Python : "
                . $process->getErrorOutput()
                . "\n"
                . $process->getOutput()
            );
        }

        $metricsFile = $outputDirectory
            . '/metrics.json';

        if (!is_file($metricsFile)) {
            throw new RuntimeException(
                "Le fichier metrics.json est absent."
            );
        }

        $payload = json_decode(
            file_get_contents($metricsFile),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        foreach (
            ['Transformer', 'H1', 'H2', 'H3', 'H4']
            as $configuration
        ) {
            if (!isset(
                $payload['metrics'][$configuration]
            )) {
                throw new RuntimeException(
                    "Résultat manquant : {$configuration}"
                );
            }
        }

        return [
            'output_directory' => $outputDirectory,
            'metrics' => $payload,
            'stdout' => $process->getOutput(),
        ];
    }

    private function absolutePath(string $path): string
    {
        if (str_starts_with($path, '/')) {
            return $path;
        }

        return base_path($path);
    }
}