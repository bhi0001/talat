<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;

class TrainingWorkerService
{
    /**
     * Nom du service systemd utilisateur.
     */
    private function serviceName(): string
    {
        return (string) config(
            'training.worker.service_name',
            'kelou-training-worker'
        );
    }


    /**
     * Retourne les processus queue:work correspondant
     * au moteur KÉLOU.
     */
    private function workerProcesses(): array
    {
        $result = Process::run([
            'ps',
            '-eo',
            'pid=,args=',
        ]);

        if (! $result->successful()) {
            return [];
        }

        $connection = (string) config(
            'training.queue.connection',
            'database'
        );

        $queue = (string) config(
            'training.queue.name',
            'default'
        );

        $lines = preg_split(
            '/\r\n|\r|\n/',
            trim($result->output())
        ) ?: [];

        $workers = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if (! preg_match(
                '/^(\d+)\s+(.+)$/',
                $line,
                $matches
            )) {
                continue;
            }

            $pid = (int) $matches[1];
            $command = trim($matches[2]);

            if (! str_contains(
                $command,
                'artisan queue:work'
            )) {
                continue;
            }

            if (! str_contains(
                $command,
                'queue:work ' . $connection
            )) {
                continue;
            }

            if (! str_contains(
                $command,
                '--queue=' . $queue
            )) {
                continue;
            }

            $workers[] = [
                'pid' => $pid,
                'command' => $command,
            ];
        }

        return $workers;
    }


    /**
     * Vérifie systemd.
     */
    public function systemdStatus(): array
    {
        $service =
            $this->serviceName()
            . '.service';

        $result = Process::run([
            'systemctl',
            '--user',
            'is-active',
            $service,
        ]);

        $status = trim(
            $result->output()
        );

        return [
            'available' =>
                $result->successful()
                || in_array(
                    $status,
                    [
                        'active',
                        'inactive',
                        'failed',
                        'activating',
                        'deactivating',
                    ],
                    true
                ),

            'active' =>
                $status === 'active',

            'status' =>
                $status !== ''
                    ? $status
                    : 'unknown',

            'service' =>
                $service,
        ];
    }


    /**
     * Vérifie si le worker KÉLOU est réellement actif.
     */
    public function isRunning(): bool
    {
        return count(
            $this->workerProcesses()
        ) > 0;
    }


    /**
     * État détaillé.
     */
    public function status(): array
    {
        $workers =
            $this->workerProcesses();

        $systemd =
            $this->systemdStatus();

        return [
            'running' =>
                count($workers) > 0,

            'workers_count' =>
                count($workers),

            'workers' =>
                $workers,

            'connection' =>
                config(
                    'training.queue.connection'
                ),

            'queue' =>
                config(
                    'training.queue.name'
                ),

            'timeout' =>
                (int) config(
                    'training.queue.timeout'
                ),

            'tries' =>
                (int) config(
                    'training.queue.tries'
                ),

            'service_name' =>
                $this->serviceName(),

            'log_path' =>
                config(
                    'training.logs.worker'
                ),

            'systemd' =>
                $systemd,
        ];
    }


    /**
     * Démarre le worker via systemd.
     */
    public function start(): array
    {
        if ($this->isRunning()) {
            return [
                'success' => true,

                'already_running' => true,

                'message' =>
                    'Le worker KÉLOU est déjà actif.',

                'status' =>
                    $this->status(),
            ];
        }

        $service =
            $this->serviceName()
            . '.service';

        $result = Process::run([
            'systemctl',
            '--user',
            'start',
            $service,
        ]);

        if (! $result->successful()) {
            return [
                'success' => false,

                'already_running' => false,

                'message' =>
                    'Impossible de démarrer le service systemd KÉLOU.',

                'error' =>
                    trim(
                        $result->errorOutput()
                    ),

                'status' =>
                    $this->status(),
            ];
        }

        usleep(
            500000
        );

        $status =
            $this->status();

        return [
            'success' =>
                $status['running']
                && (
                    $status['systemd']['active']
                    ?? false
                ),

            'already_running' =>
                false,

            'message' =>
                $status['running']
                    ? 'Le worker KÉLOU a été démarré via systemd.'
                    : 'Le service systemd a été lancé, mais le worker n’est pas détecté.',

            'status' =>
                $status,
        ];
    }


    /**
     * Arrête le worker via systemd.
     */
    public function stop(): array
    {
        $service =
            $this->serviceName()
            . '.service';

        $result = Process::run([
            'systemctl',
            '--user',
            'stop',
            $service,
        ]);

        if (! $result->successful()) {
            return [
                'success' => false,

                'message' =>
                    'Impossible d’arrêter le service systemd KÉLOU.',

                'error' =>
                    trim(
                        $result->errorOutput()
                    ),

                'status' =>
                    $this->status(),
            ];
        }

        usleep(
            500000
        );

        $status =
            $this->status();

        return [
            'success' =>
                ! $status['running'],

            'message' =>
                ! $status['running']
                    ? 'Le worker KÉLOU est arrêté.'
                    : 'Le worker KÉLOU semble toujours actif.',

            'status' =>
                $status,
        ];
    }


    /**
     * Redémarre le worker via systemd.
     */
    public function restart(): array
    {
        $service =
            $this->serviceName()
            . '.service';

        $result = Process::run([
            'systemctl',
            '--user',
            'restart',
            $service,
        ]);

        if (! $result->successful()) {
            return [
                'success' => false,

                'message' =>
                    'Impossible de redémarrer le service systemd KÉLOU.',

                'error' =>
                    trim(
                        $result->errorOutput()
                    ),

                'status' =>
                    $this->status(),
            ];
        }

        usleep(
            700000
        );

        $status =
            $this->status();

        return [
            'success' =>
                $status['running']
                && (
                    $status['systemd']['active']
                    ?? false
                ),

            'restart' =>
                true,

            'message' =>
                $status['running']
                    ? 'Le worker KÉLOU a été redémarré via systemd.'
                    : 'Le service systemd a été redémarré, mais le worker n’est pas détecté.',

            'status' =>
                $status,
        ];
    }
}