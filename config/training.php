<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Environnement Python KÉLOU
    |--------------------------------------------------------------------------
    |
    | Tous les chemins sont construits dynamiquement à partir de la racine
    | Laravel. Ainsi, si le projet KÉLOU est déplacé vers un autre dossier
    | ou une autre machine, aucun chemin absolu n'est à modifier ici.
    |
    */

    'python' => [

        'binary' => env(
            'TRAINING_PYTHON_BINARY',
            base_path('training/.venv/bin/python')
        ),

        'module' => env(
            'TRAINING_PYTHON_MODULE',
            'training.train'
        ),

        'working_directory' => env(
            'TRAINING_WORKING_DIRECTORY',
            base_path()
        ),

        'training_directory' => env(
            'TRAINING_DIRECTORY',
            base_path('training')
        ),

        'output_directory' => env(
            'TRAINING_OUTPUT_DIRECTORY',
            base_path('training/output')
        ),

    ],


    /*
    |--------------------------------------------------------------------------
    | Queue d'entraînement
    |--------------------------------------------------------------------------
    */

    'queue' => [

        'connection' => env(
            'TRAINING_QUEUE_CONNECTION',
            'database'
        ),

        'name' => env(
            'TRAINING_QUEUE_NAME',
            'default'
        ),

        /*
        | 8 heures maximum pour un job d'entraînement.
        */
        'timeout' => (int) env(
            'TRAINING_QUEUE_TIMEOUT',
            28800
        ),

        /*
        | retry_after doit rester supérieur au timeout du worker.
        | 32400 secondes = 9 heures.
        */
        'retry_after' => (int) env(
            'TRAINING_QUEUE_RETRY_AFTER',
            32400
        ),

        'tries' => (int) env(
            'TRAINING_QUEUE_TRIES',
            1
        ),

    ],


    /*
    |--------------------------------------------------------------------------
    | Worker d'entraînement
    |--------------------------------------------------------------------------
    */

    'worker' => [

        /*
        | Nom logique du worker KÉLOU.
        | Le service systemd sera configuré plus tard à l'étape 8.
        */
        'service_name' => env(
            'TRAINING_WORKER_SERVICE',
            'kelou-training-worker'
        ),

        /*
        | Intervalle de vérification utilisé plus tard par le service
        | de supervision.
        */
        'healthcheck_seconds' => (int) env(
            'TRAINING_WORKER_HEALTHCHECK',
            30
        ),

    ],


    /*
    |--------------------------------------------------------------------------
    | Fichiers de journalisation
    |--------------------------------------------------------------------------
    */

    'logs' => [

        'worker' => env(
            'TRAINING_WORKER_LOG',
            storage_path('logs/kelou-worker.log')
        ),

    ],


    /*
    |--------------------------------------------------------------------------
    | Statuts applicatifs
    |--------------------------------------------------------------------------
    */

    'statuses' => [

        'model' => [
            'draft',
            'queued',
            'training',
            'completed',
            'failed',
        ],

        'campaign' => [
            'draft',
            'queued',
            'running',
            'completed',
            'failed',
        ],

    ],

];