<x-app-layout>

    <div class="mx-auto max-w-7xl">

        {{-- =========================================================
             EN-TÊTE
        ========================================================== --}}
        <div class="mb-8 flex flex-col gap-4
                    lg:flex-row lg:items-center
                    lg:justify-between">

            <div>

                <div class="flex flex-wrap items-center gap-3">

                    <h1 class="text-3xl font-bold text-gray-900">
                        {{ $model->name }}
                    </h1>

                    @if($model->version)

                        <span class="rounded-full bg-gray-100
                                     px-3 py-1 text-sm
                                     font-semibold text-gray-700">

                            {{ $model->version }}

                        </span>

                    @endif


                    @if($model->is_active)

                        <span class="rounded-full bg-green-100
                                     px-3 py-1 text-sm
                                     font-semibold text-green-700">

                            Modèle KÉLOU actif

                        </span>

                    @endif

                </div>


                <p class="mt-2 text-gray-500">
                    Expérience de traduction automatique
                    {{ $model->source_language }}
                    →
                    {{ $model->target_language }}
                </p>

            </div>


            {{-- =====================================================
                 ACTIONS PRINCIPALES
            ====================================================== --}}
            <div class="flex flex-wrap gap-3">

                {{-- Retour --}}
                <a
                    href="{{ route('models.index') }}"
                    class="rounded-xl border border-gray-300
                           px-5 py-3 text-sm font-semibold
                           text-gray-700 hover:bg-gray-50"
                >
                    Retour
                </a>


                {{-- Modifier --}}
                @if(! in_array($model->status, ['queued', 'training'], true))

                    <a
                        href="{{ route(
                            'models.edit',
                            $model
                        ) }}"
                        class="rounded-xl border border-blue-300
                               bg-blue-50 px-5 py-3
                               text-sm font-semibold
                               text-blue-700
                               hover:bg-blue-100"
                    >
                        Modifier l’expérience
                    </a>

                @endif


                {{-- Activer --}}
                @if(
                    $model->status === 'completed'
                    && ! $model->is_active
                )

                    <form
                        method="POST"
                        action="{{ route(
                            'models.activate',
                            $model
                        ) }}"
                    >

                        @csrf

                        <button
                            type="submit"
                            class="rounded-xl bg-green-600
                                   px-5 py-3 text-sm
                                   font-semibold text-white
                                   hover:bg-green-700"
                        >
                            Définir comme actif
                        </button>

                    </form>

                @endif


                {{-- Rapport PDF individuel --}}
                @if(
                    $model->status === 'completed'
                    && Route::has('models.report.pdf')
                )

                    <a
                        href="{{ route(
                            'models.report.pdf',
                            $model
                        ) }}"
                        class="rounded-xl bg-red-600
                               px-5 py-3 text-sm
                               font-semibold text-white
                               hover:bg-red-700"
                    >
                        Exporter le rapport PDF
                    </a>

                @endif

            </div>

        </div>


        {{-- =========================================================
             MESSAGES
        ========================================================== --}}
        @if(session('success'))

            <div class="mb-6 rounded-xl border border-green-200
                        bg-green-50 p-4 text-green-700">

                {{ session('success') }}

            </div>

        @endif


        @if(session('error'))

            <div class="mb-6 rounded-xl border border-red-200
                        bg-red-50 p-4 text-red-700">

                {{ session('error') }}

            </div>

        @endif


        {{-- =========================================================
             STATUT
        ========================================================== --}}
        <div class="grid grid-cols-2 gap-4
                    lg:grid-cols-5">

            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Statut
                </p>

                <div class="mt-3">

                    @switch($model->status)

                        @case('draft')

                            <span class="rounded-full bg-gray-100
                                         px-3 py-1 text-sm
                                         font-semibold text-gray-700">
                                Brouillon
                            </span>

                            @break


                        @case('queued')

                            <span class="rounded-full bg-amber-100
                                         px-3 py-1 text-sm
                                         font-semibold text-amber-700">
                                En attente
                            </span>

                            @break


                        @case('training')

                            <span class="rounded-full bg-blue-100
                                         px-3 py-1 text-sm
                                         font-semibold text-blue-700">
                                En entraînement
                            </span>

                            @break


                        @case('completed')

                            <span class="rounded-full bg-green-100
                                         px-3 py-1 text-sm
                                         font-semibold text-green-700">
                                Terminé
                            </span>

                            @break


                        @case('failed')

                            <span class="rounded-full bg-red-100
                                         px-3 py-1 text-sm
                                         font-semibold text-red-700">
                                Échec
                            </span>

                            @break


                        @default

                            <span class="rounded-full bg-gray-100
                                         px-3 py-1 text-sm
                                         font-semibold text-gray-700">
                                {{ ucfirst($model->status) }}
                            </span>

                    @endswitch

                </div>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Architecture
                </p>

                <p class="mt-2 font-bold text-gray-900">
                    {{ str_replace(
                        '_',
                        ' ',
                        strtoupper($model->architecture)
                    ) }}
                </p>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Framework
                </p>

                <p class="mt-2 font-bold text-gray-900">
                    {{ $model->framework
                        ? ucfirst($model->framework)
                        : '—'
                    }}
                </p>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Dataset
                </p>

                <p class="mt-2 font-bold text-gray-900">
                    {{ $model->datasetVersion?->name
                        ?? '—'
                    }}
                </p>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Seed
                </p>

                <p class="mt-2 font-bold text-gray-900">
                    {{ $model->seed ?? '—' }}
                </p>

            </div>

        </div>


        {{-- =========================================================
             MÉTRIQUES
        ========================================================== --}}
        <div class="mt-8">

            <h2 class="text-xl font-bold text-gray-900">
                Résultats de l'expérience
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Métriques enregistrées après entraînement et évaluation.
            </p>

        </div>


        <div class="mt-5 grid grid-cols-2 gap-4
                    md:grid-cols-3 xl:grid-cols-5">

            {{-- BLEU --}}
            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    BLEU
                </p>

                <p class="mt-2 text-2xl font-bold text-blue-600">

                    {{ $model->bleu_score !== null
                        ? number_format(
                            (float) $model->bleu_score,
                            2,
                            ',',
                            ' '
                        )
                        : '—'
                    }}

                </p>

            </div>


            {{-- chrF --}}
            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    chrF
                </p>

                <p class="mt-2 text-2xl font-bold text-green-600">

                    {{ $model->chrf_score !== null
                        ? number_format(
                            (float) $model->chrf_score,
                            2,
                            ',',
                            ' '
                        )
                        : '—'
                    }}

                </p>

            </div>


            {{-- TER --}}
            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    TER
                </p>

                <p class="mt-2 text-2xl font-bold text-purple-600">

                    {{ $model->ter_score !== null
                        ? number_format(
                            (float) $model->ter_score,
                            2,
                            ',',
                            ' '
                        )
                        : '—'
                    }}

                </p>

            </div>


            {{-- Training Loss --}}
            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Training Loss
                </p>

                <p class="mt-2 text-2xl font-bold text-gray-900">

                    {{ $model->training_loss !== null
                        ? number_format(
                            (float) $model->training_loss,
                            4,
                            ',',
                            ' '
                        )
                        : '—'
                    }}

                </p>

            </div>


            {{-- Validation Loss --}}
            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Validation Loss
                </p>

                <p class="mt-2 text-2xl font-bold text-gray-900">

                    {{ $model->validation_loss !== null
                        ? number_format(
                            (float) $model->validation_loss,
                            4,
                            ',',
                            ' '
                        )
                        : '—'
                    }}

                </p>

            </div>

        </div>


        {{-- =========================================================
             CONFIGURATION
        ========================================================== --}}
        <div class="mt-8 grid grid-cols-1 gap-6
                    xl:grid-cols-2">

            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

                <h2 class="text-lg font-bold text-gray-900">
                    Configuration d'entraînement
                </h2>


                <div class="mt-5 grid grid-cols-2 gap-5">

                    @foreach([
                        'Epochs' => $model->epochs,
                        'Batch size' => $model->batch_size,
                        'Learning rate' => $model->learning_rate,
                        'Embedding dim.' => $model->embedding_dim,
                        'Hidden dim.' => $model->hidden_dim,
                        'Couches' => $model->num_layers,
                        'Têtes attention' => $model->num_heads,
                        'Dropout' => $model->dropout,
                    ] as $label => $value)

                        <div>

                            <p class="text-xs uppercase
                                      tracking-wide text-gray-400">
                                {{ $label }}
                            </p>

                            <p class="mt-1 font-semibold text-gray-800">
                                {{ $value ?? '—' }}
                            </p>

                        </div>

                    @endforeach

                </div>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

                <h2 class="text-lg font-bold text-gray-900">
                    Informations d'exécution
                </h2>


                <div class="mt-5 space-y-4">

                    <div class="flex justify-between gap-4">

                        <span class="text-gray-500">
                            Créée par
                        </span>

                        <strong class="text-gray-800">
                            {{ $model->creator?->name ?? '—' }}
                        </strong>

                    </div>


                    <div class="flex justify-between gap-4">

                        <span class="text-gray-500">
                            Créée le
                        </span>

                        <strong class="text-gray-800">
                            {{ $model->created_at?->format(
                                'd/m/Y H:i'
                            ) ?? '—' }}
                        </strong>

                    </div>


                    <div class="flex justify-between gap-4">

                        <span class="text-gray-500">
                            Entraînée le
                        </span>

                        <strong class="text-gray-800">
                            {{ $model->trained_at?->format(
                                'd/m/Y H:i'
                            ) ?? '—' }}
                        </strong>

                    </div>


                    <div class="flex justify-between gap-4">

                        <span class="text-gray-500">
                            Durée
                        </span>

                        <strong class="text-gray-800">

                            @if($model->training_duration_seconds)

                                {{ gmdate(
                                    'H:i:s',
                                    $model->training_duration_seconds
                                ) }}

                            @else

                                —

                            @endif

                        </strong>

                    </div>

                </div>

            </div>

        </div>


        {{-- =========================================================
             ARTEFACTS
        ========================================================== --}}
        <div class="mt-6 rounded-2xl border border-gray-200
                    bg-white p-6 shadow-sm">

            <h2 class="text-lg font-bold text-gray-900">
                Artefacts du modèle
            </h2>


            <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-3">

                <div>

                    <p class="text-xs uppercase text-gray-400">
                        Modèle
                    </p>

                    <p class="mt-1 break-all
                              text-sm font-semibold text-gray-700">
                        {{ $model->model_path ?? '—' }}
                    </p>

                </div>


                <div>

                    <p class="text-xs uppercase text-gray-400">
                        Tokenizer
                    </p>

                    <p class="mt-1 break-all
                              text-sm font-semibold text-gray-700">
                        {{ $model->tokenizer_path ?? '—' }}
                    </p>

                </div>


                <div>

                    <p class="text-xs uppercase text-gray-400">
                        Configuration
                    </p>

                    <p class="mt-1 break-all
                              text-sm font-semibold text-gray-700">
                        {{ $model->config_path ?? '—' }}
                    </p>

                </div>

            </div>

        </div>


        {{-- =========================================================
             DESCRIPTION
        ========================================================== --}}
        @if($model->description || $model->notes)

            <div class="mt-6 grid grid-cols-1 gap-6
                        xl:grid-cols-2">

                <div class="rounded-2xl border border-gray-200
                            bg-white p-6 shadow-sm">

                    <h2 class="font-bold text-gray-900">
                        Description scientifique
                    </h2>

                    <p class="mt-4 whitespace-pre-line
                              text-sm leading-7 text-gray-600">
                        {{ $model->description ?? '—' }}
                    </p>

                </div>


                <div class="rounded-2xl border border-gray-200
                            bg-white p-6 shadow-sm">

                    <h2 class="font-bold text-gray-900">
                        Notes
                    </h2>

                    <p class="mt-4 whitespace-pre-line
                              text-sm leading-7 text-gray-600">
                        {{ $model->notes ?? '—' }}
                    </p>

                </div>

            </div>

        @endif


        {{-- =========================================================
             ÉTAT DU MOTEUR KÉLOU
        ========================================================== --}}
        @if(isset($trainingEnvironment, $workerStatus))

            <div class="mt-8 rounded-2xl border
                        {{ ($trainingEnvironment['ready'] ?? false) && ($workerStatus['running'] ?? false)
                            ? 'border-green-200 bg-green-50'
                            : 'border-amber-200 bg-amber-50' }}
                        p-5">

                <div class="flex flex-col gap-3
                            md:flex-row md:items-center
                            md:justify-between">

                    <div>
                        <h2 class="font-bold
                                   {{ ($trainingEnvironment['ready'] ?? false) && ($workerStatus['running'] ?? false)
                                        ? 'text-green-900'
                                        : 'text-amber-900' }}">
                            Moteur d’entraînement KÉLOU
                        </h2>

                        <p class="mt-1 text-sm
                                  {{ ($trainingEnvironment['ready'] ?? false) && ($workerStatus['running'] ?? false)
                                        ? 'text-green-700'
                                        : 'text-amber-700' }}">
                            Environnement :
                            <strong>{{ ($trainingEnvironment['ready'] ?? false) ? 'prêt' : 'à vérifier' }}</strong>
                            —
                            Worker :
                            <strong>{{ ($workerStatus['running'] ?? false) ? 'actif' : 'arrêté' }}</strong>
                            —
                            File :
                            <strong>{{ $trainingEnvironment['database']['jobs_pending'] ?? 0 }}</strong>
                            job(s)
                        </p>
                    </div>

                    <span class="rounded-full px-3 py-1 text-xs font-semibold
                                 {{ ($trainingEnvironment['ready'] ?? false) && ($workerStatus['running'] ?? false)
                                    ? 'bg-green-100 text-green-800'
                                    : 'bg-amber-100 text-amber-800' }}">
                        {{ ($trainingEnvironment['ready'] ?? false) && ($workerStatus['running'] ?? false)
                            ? 'Prêt'
                            : 'Vérification requise' }}
                    </span>

                </div>

            </div>

        @endif


        {{-- =========================================================
             ENTRAÎNEMENT
        ========================================================== --}}
        <div class="mt-8 rounded-2xl
                    border border-blue-200
                    bg-blue-50 p-6">

            <div class="flex flex-col gap-5
                        lg:flex-row lg:items-center
                        lg:justify-between">

                <div>

                    <h2 class="font-bold text-blue-900">
                        Entraînement du modèle
                    </h2>


                    @if($model->status === 'draft')

                        <p class="mt-2 text-sm text-blue-700">
                            Cette expérience est prête à être envoyée
                            au moteur Python/PyTorch.
                        </p>


                    @elseif($model->status === 'queued')

                        <p class="mt-2 text-sm text-amber-700">
                            Cette expérience est dans la file d’attente.
                            Elle passera automatiquement à « En entraînement »
                            dès que le worker KÉLOU commencera son exécution.
                        </p>


                    @elseif($model->status === 'training')

                        <p class="mt-2 text-sm text-blue-700">
                            L'entraînement de cette expérience est
                            actuellement en cours.
                        </p>


                    @elseif($model->status === 'completed')

                        <p class="mt-2 text-sm text-blue-700">
                            L'entraînement est terminé.
                            Les métriques sont disponibles ci-dessus.
                        </p>


                    @elseif($model->status === 'failed')

                        <p class="mt-2 text-sm text-red-700">
                            L'entraînement précédent a échoué.
                            Vérifiez la configuration avant de relancer.
                        </p>


                    @else

                        <p class="mt-2 text-sm text-blue-700">
                            Cette expérience nécessite une vérification.
                        </p>

                    @endif

                </div>


                {{-- Lancer / relancer uniquement si disponible --}}
                @if(
                    in_array(
                        $model->status,
                        ['draft', 'failed'],
                        true
                    )
                )

                    <form
                        method="POST"
                        action="{{ route(
                            'models.train',
                            $model
                        ) }}"
                    >

                        @csrf

                        <button
                            type="submit"
                            class="rounded-xl bg-blue-600
                                   px-6 py-3 text-sm
                                   font-semibold text-white
                                   hover:bg-blue-700"
                        >
                            Lancer l'entraînement
                        </button>

                    </form>

                @endif

            </div>

        </div>

    </div>

</x-app-layout>