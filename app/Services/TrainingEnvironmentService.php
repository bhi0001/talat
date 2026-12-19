<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TrainingEnvironmentService
{
    /**
     * Retourne un diagnostic complet de l'environnement
     * d'entraînement KÉLOU.
     */
    public function diagnose(): array
    {
        $pythonBinary = config(
            'training.python.binary'
        );

        $trainingDirectory = config(
            'training.python.training_directory'
        );

        $outputDirectory = config(
            'training.python.output_directory'
        );

        $queueConnection = config(
            'training.queue.connection'
        );

        $queueName = config(
            'training.queue.name'
        );

        $timeout = (int) config(
            'training.queue.timeout'
        );

        $retryAfter = (int) config(
            'training.queue.retry_after'
        );

        return [
            /*
            |--------------------------------------------------------------------------
            | Application
            |--------------------------------------------------------------------------
            */

            'application' => [
                'name' => config('app.name'),
                'environment' => app()->environment(),
                'base_path' => base_path(),
            ],

            /*
            |--------------------------------------------------------------------------
            | Python
            |--------------------------------------------------------------------------
            */

            'python' => [
                'binary' => $pythonBinary,

                'exists' => is_file(
                    $pythonBinary
                ),

                'executable' => is_file($pythonBinary)
                    && is_executable($pythonBinary),

                'training_directory' =>
                    $trainingDirectory,

                'training_directory_exists' =>
                    is_dir($trainingDirectory),

                'output_directory' =>
                    $outputDirectory,

                'output_directory_exists' =>
                    is_dir($outputDirectory),

                'train_module_exists' =>
                    is_file(
                        base_path(
                            'training/train.py'
                        )
                    ),
            ],

            /*
            |--------------------------------------------------------------------------
            | Queue
            |--------------------------------------------------------------------------
            */

            'queue' => [
                'default_connection' =>
                    config('queue.default'),

                'training_connection' =>
                    $queueConnection,

                'queue_name' =>
                    $queueName,

                'timeout' =>
                    $timeout,

                'retry_after' =>
                    $retryAfter,

                'tries' =>
                    (int) config(
                        'training.queue.tries'
                    ),

                'timeout_is_valid' =>
                    $retryAfter > $timeout,
            ],

            /*
            |--------------------------------------------------------------------------
            | Base de données
            |--------------------------------------------------------------------------
            */

            'database' => [
                'connection' =>
                    config('database.default'),

                'jobs_table_exists' =>
                    Schema::hasTable('jobs'),

                'failed_jobs_table_exists' =>
                    Schema::hasTable(
                        'failed_jobs'
                    ),

                'translation_models_table_exists' =>
                    Schema::hasTable(
                        'translation_models'
                    ),

                'experimental_campaigns_table_exists' =>
                    Schema::hasTable(
                        'experimental_campaigns'
                    ),

                'jobs_pending' =>
                    Schema::hasTable('jobs')
                        ? DB::table('jobs')->count()
                        : null,

                'failed_jobs' =>
                    Schema::hasTable('failed_jobs')
                        ? DB::table(
                            'failed_jobs'
                        )->count()
                        : null,
            ],

            /*
            |--------------------------------------------------------------------------
            | Worker
            |--------------------------------------------------------------------------
            */

            'worker' => [
                'service_name' =>
                    config(
                        'training.worker.service_name'
                    ),

                'healthcheck_seconds' =>
                    (int) config(
                        'training.worker.healthcheck_seconds'
                    ),

                'log_path' =>
                    config(
                        'training.logs.worker'
                    ),
            ],

            /*
            |--------------------------------------------------------------------------
            | État général
            |--------------------------------------------------------------------------
            */

            'ready' =>
                is_file($pythonBinary)
                && is_executable($pythonBinary)
                && is_dir($trainingDirectory)
                && is_file(
                    base_path('training/train.py')
                )
                && Schema::hasTable('jobs')
                && Schema::hasTable(
                    'failed_jobs'
                )
                && Schema::hasTable(
                    'translation_models'
                )
                && $retryAfter > $timeout,
        ];
    }


    /**
     * Retourne simplement true/false.
     */
    public function isReady(): bool
    {
        return (bool) (
            $this->diagnose()['ready']
            ?? false
        );
    }
}