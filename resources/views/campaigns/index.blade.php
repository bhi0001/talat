<x-app-layout>

    <div class="mx-auto max-w-7xl">

        {{-- =========================================================
             EN-TÊTE
        ========================================================== --}}
        <div class="mb-8 flex flex-col gap-4
                    md:flex-row md:items-center
                    md:justify-between">

            <div>

                <h1 class="text-3xl font-bold text-gray-900">
                    Campagnes expérimentales
                </h1>

                <p class="mt-2 text-gray-500">
                    Gestion des protocoles comparatifs KÉLOU,
                    suivi des entraînements et production
                    des rapports scientifiques.
                </p>

            </div>

            <div class="flex flex-wrap gap-3">

                <a
                    href="{{ route('models.comparison') }}"
                    class="rounded-xl border border-blue-300
                           bg-white px-5 py-3
                           text-sm font-semibold text-blue-700
                           hover:bg-blue-50"
                >
                    Comparaison globale
                </a>

                <a
                    href="{{ route('campaigns.create') }}"
                    class="rounded-xl bg-purple-600
                           px-5 py-3
                           text-sm font-semibold text-white
                           hover:bg-purple-700"
                >
                    Nouvelle campagne
                </a>

            </div>

        </div>


        {{-- =========================================================
             MESSAGES
        ========================================================== --}}
        @if(session('success'))

            <div class="mb-6 rounded-xl
                        border border-green-200
                        bg-green-50 p-4
                        text-green-700">

                {{ session('success') }}

            </div>

        @endif


        @if(session('error'))

            <div class="mb-6 rounded-xl
                        border border-red-200
                        bg-red-50 p-4
                        text-red-700">

                {{ session('error') }}

            </div>

        @endif


        {{-- =========================================================
             ÉTAT DU MOTEUR KÉLOU
        ========================================================== --}}
        @if(isset($trainingEnvironment, $workerStatus))

            <div class="mb-6 rounded-2xl border
                        {{ ($trainingEnvironment['ready'] ?? false) && ($workerStatus['running'] ?? false)
                            ? 'border-green-200 bg-green-50'
                            : 'border-amber-200 bg-amber-50' }}
                        p-5">

                <div class="flex flex-col gap-3
                            md:flex-row md:items-center
                            md:justify-between">

                    <div>
                        <p class="font-bold
                                  {{ ($trainingEnvironment['ready'] ?? false) && ($workerStatus['running'] ?? false)
                                       ? 'text-green-900'
                                       : 'text-amber-900' }}">
                            Moteur d’entraînement KÉLOU
                        </p>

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
                            Jobs :
                            <strong>{{ $trainingEnvironment['database']['jobs_pending'] ?? 0 }}</strong>
                        </p>
                    </div>

                </div>

            </div>

        @endif


        {{-- =========================================================
             LISTE DES CAMPAGNES
        ========================================================== --}}
        <div class="space-y-6">

            @forelse($campaigns as $campaign)

                @php

                    $models = $campaign->translationModels;

                    $totalModels = $models->count();

                    $completedModels = $models
                        ->where('status', 'completed')
                        ->count();

                    $queuedModels = $models
                        ->where('status', 'queued')
                        ->count();

                    $trainingModels = $models
                        ->where('status', 'training')
                        ->count();

                    $failedModels = $models
                        ->where('status', 'failed')
                        ->count();

                    $draftModels = $models
                        ->where('status', 'draft')
                        ->count();

                    $progress = $totalModels > 0
                        ? ($completedModels / $totalModels) * 100
                        : 0;

                @endphp


                <div class="overflow-hidden rounded-2xl
                            border border-gray-200
                            bg-white shadow-sm">

                    {{-- =================================================
                         EN-TÊTE CAMPAGNE
                    ================================================== --}}
                    <div class="border-b border-gray-200 p-6">

                        <div class="flex flex-col gap-4
                                    lg:flex-row
                                    lg:items-start
                                    lg:justify-between">

                            <div>

                                <div class="flex flex-wrap
                                            items-center gap-3">

                                    <h2 class="text-xl font-bold
                                               text-gray-900">

                                        {{ $campaign->name }}

                                    </h2>


                                    @switch($campaign->status)

                                        @case('draft')

                                            <span class="rounded-full
                                                         bg-gray-100
                                                         px-3 py-1
                                                         text-xs font-semibold
                                                         text-gray-700">
                                                Brouillon
                                            </span>

                                            @break


                                        @case('queued')

                                            <span class="rounded-full
                                                         bg-amber-100
                                                         px-3 py-1
                                                         text-xs font-semibold
                                                         text-amber-700">
                                                En attente
                                            </span>

                                            @break


                                        @case('running')

                                            <span class="rounded-full
                                                         bg-blue-100
                                                         px-3 py-1
                                                         text-xs font-semibold
                                                         text-blue-700">
                                                En cours
                                            </span>

                                            @break


                                        @case('completed')

                                            <span class="rounded-full
                                                         bg-green-100
                                                         px-3 py-1
                                                         text-xs font-semibold
                                                         text-green-700">
                                                Terminée
                                            </span>

                                            @break


                                        @case('failed')

                                            <span class="rounded-full
                                                         bg-red-100
                                                         px-3 py-1
                                                         text-xs font-semibold
                                                         text-red-700">
                                                Échec
                                            </span>

                                            @break


                                        @default

                                            <span class="rounded-full
                                                         bg-gray-100
                                                         px-3 py-1
                                                         text-xs font-semibold
                                                         text-gray-700">

                                                {{ ucfirst(
                                                    $campaign->status
                                                ) }}

                                            </span>

                                    @endswitch

                                </div>


                                <p class="mt-2 text-sm text-gray-500">

                                    Dataset :

                                    <strong>
                                        {{ $campaign
                                            ->datasetVersion
                                            ?->name
                                            ?? '—'
                                        }}
                                    </strong>

                                </p>


                                @if($campaign->description)

                                    <p class="mt-2 max-w-3xl
                                              text-sm leading-6
                                              text-gray-500">

                                        {{ $campaign->description }}

                                    </p>

                                @endif

                            </div>


                            {{-- =================================================
                                 ACTIONS PRINCIPALES
                            ================================================== --}}
                            <div class="flex flex-wrap gap-3">

                                {{-- Lancer / relancer --}}
                                @if(
                                    in_array(
                                        $campaign->status,
                                        [
                                            'draft',
                                            'failed',
                                        ],
                                        true
                                    )
                                )

                                    <form
                                        method="POST"
                                        action="{{ route(
                                            'campaigns.run',
                                            $campaign
                                        ) }}"
                                    >

                                        @csrf

                                        <button
                                            type="submit"
                                            onclick="return confirm(
                                                'Lancer cette campagne expérimentale ? Les trois architectures seront entraînées séquentiellement.'
                                            )"
                                            class="rounded-xl
                                                   bg-green-600
                                                   px-5 py-3
                                                   text-sm font-semibold
                                                   text-white
                                                   hover:bg-green-700"
                                        >
                                            Lancer la campagne
                                        </button>

                                    </form>

                                @endif


                                {{-- Résultats scientifiques --}}
                                <a
                                    href="{{ route(
                                        'campaigns.comparison',
                                        $campaign
                                    ) }}"
                                    class="rounded-xl
                                           border border-blue-300
                                           bg-white
                                           px-5 py-3
                                           text-sm font-semibold
                                           text-blue-700
                                           hover:bg-blue-50"
                                >
                                    Résultats scientifiques
                                </a>


                                {{-- Rapport scientifique --}}
                                @if($campaign->status === 'completed')

                                    <a
                                        href="{{ route(
                                            'campaigns.report',
                                            $campaign
                                        ) }}"
                                        class="rounded-xl
                                               bg-emerald-600
                                               px-5 py-3
                                               text-sm font-semibold
                                               text-white
                                               hover:bg-emerald-700"
                                    >
                                        Rapport scientifique
                                    </a>

                                @endif

                            </div>

                        </div>

                    </div>


                    {{-- =================================================
                         PROTOCOLE
                    ================================================== --}}
                    <div class="grid grid-cols-2 gap-4
                                border-b border-gray-200
                                bg-gray-50 p-5
                                md:grid-cols-4
                                xl:grid-cols-8">

                        <div>
                            <p class="text-xs uppercase text-gray-400">
                                Epochs
                            </p>
                            <p class="mt-1 font-semibold text-gray-800">
                                {{ $campaign->epochs }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs uppercase text-gray-400">
                                Batch
                            </p>
                            <p class="mt-1 font-semibold text-gray-800">
                                {{ $campaign->batch_size }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs uppercase text-gray-400">
                                Learning rate
                            </p>
                            <p class="mt-1 font-semibold text-gray-800">
                                {{ $campaign->learning_rate }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs uppercase text-gray-400">
                                Seed
                            </p>
                            <p class="mt-1 font-semibold text-gray-800">
                                {{ $campaign->seed }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs uppercase text-gray-400">
                                Embedding
                            </p>
                            <p class="mt-1 font-semibold text-gray-800">
                                {{ $campaign->embedding_dim }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs uppercase text-gray-400">
                                Hidden
                            </p>
                            <p class="mt-1 font-semibold text-gray-800">
                                {{ $campaign->hidden_dim }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs uppercase text-gray-400">
                                Couches
                            </p>
                            <p class="mt-1 font-semibold text-gray-800">
                                {{ $campaign->num_layers }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs uppercase text-gray-400">
                                Têtes
                            </p>
                            <p class="mt-1 font-semibold text-gray-800">
                                {{ $campaign->num_heads }}
                            </p>
                        </div>

                    </div>


                    {{-- =================================================
                         PROGRESSION
                    ================================================== --}}
                    <div class="border-b border-gray-200 p-6">

                        <div class="flex items-center
                                    justify-between gap-4">

                            <div>

                                <h3 class="font-bold text-gray-900">
                                    Progression
                                </h3>

                                <p class="mt-1 text-sm text-gray-500">

                                    {{ $completedModels }}
                                    /
                                    {{ $totalModels }}
                                    expériences terminées

                                </p>

                            </div>


                            <strong class="text-lg text-blue-600">

                                {{ number_format(
                                    $progress,
                                    0,
                                    ',',
                                    ' '
                                ) }} %

                            </strong>

                        </div>


                        <div class="mt-4 h-3 overflow-hidden
                                    rounded-full bg-gray-100">

                            <div
                                class="h-full rounded-full
                                       bg-blue-600 transition-all"
                                style="width:
                                    {{ min(
                                        100,
                                        max(
                                            0,
                                            $progress
                                        )
                                    ) }}%"
                            ></div>

                        </div>


                        <div class="mt-4 flex flex-wrap
                                    gap-4 text-xs text-gray-500">

                            <span>
                                Brouillons :
                                <strong>
                                    {{ $draftModels }}
                                </strong>
                            </span>

                            <span>
                                En attente :
                                <strong>
                                    {{ $queuedModels }}
                                </strong>
                            </span>

                            <span>
                                En cours :
                                <strong>
                                    {{ $trainingModels }}
                                </strong>
                            </span>

                            <span>
                                Terminés :
                                <strong>
                                    {{ $completedModels }}
                                </strong>
                            </span>

                            <span>
                                Échecs :
                                <strong>
                                    {{ $failedModels }}
                                </strong>
                            </span>

                        </div>

                    </div>


                    {{-- =================================================
                         EXPÉRIENCES
                    ================================================== --}}
                    <div class="p-6">

                        <div class="flex flex-col gap-3
                                    sm:flex-row
                                    sm:items-center
                                    sm:justify-between">

                            <div>

                                <h3 class="font-bold text-gray-900">
                                    Expériences de la campagne
                                </h3>

                                <p class="mt-1 text-sm text-gray-500">
                                    Résultats enregistrés pour
                                    chaque architecture.
                                </p>

                            </div>


                            @if($campaign->status === 'completed')

                                <div class="flex flex-wrap gap-4">

                                    <a
                                        href="{{ route(
                                            'campaigns.comparison',
                                            $campaign
                                        ) }}"
                                        class="text-sm font-semibold
                                               text-blue-600
                                               hover:text-blue-800"
                                    >
                                        Ouvrir l'analyse complète
                                    </a>


                                    <a
                                        href="{{ route(
                                            'campaigns.report',
                                            $campaign
                                        ) }}"
                                        class="text-sm font-semibold
                                               text-emerald-600
                                               hover:text-emerald-800"
                                    >
                                        Ouvrir le rapport
                                    </a>

                                </div>

                            @endif

                        </div>


                        <div class="mt-5 overflow-x-auto">

                            <table class="min-w-full
                                          divide-y divide-gray-200
                                          text-sm">

                                <thead class="bg-gray-50">

                                    <tr>

                                        <th class="px-4 py-3 text-left">
                                            Architecture
                                        </th>

                                        <th class="px-4 py-3 text-center">
                                            Statut
                                        </th>

                                        <th class="px-4 py-3 text-center">
                                            BLEU ↑
                                        </th>

                                        <th class="px-4 py-3 text-center">
                                            chrF ↑
                                        </th>

                                        <th class="px-4 py-3 text-center">
                                            TER ↓
                                        </th>

                                        <th class="px-4 py-3 text-center">
                                            Val Loss ↓
                                        </th>

                                        <th class="px-4 py-3 text-center">
                                            Durée
                                        </th>

                                        <th class="px-4 py-3 text-right">
                                            Action
                                        </th>

                                    </tr>

                                </thead>


                                <tbody class="divide-y divide-gray-100">

                                    @foreach($models as $model)

                                        @php

                                            $duration = (int) (
                                                $model
                                                    ->training_duration_seconds
                                                ?? 0
                                            );

                                            $hours = intdiv(
                                                $duration,
                                                3600
                                            );

                                            $minutes = intdiv(
                                                $duration % 3600,
                                                60
                                            );

                                            $seconds =
                                                $duration % 60;

                                            $durationFormatted = (
                                                $model
                                                    ->training_duration_seconds
                                                !== null
                                            )
                                                ? sprintf(
                                                    '%02d:%02d:%02d',
                                                    $hours,
                                                    $minutes,
                                                    $seconds
                                                )
                                                : '—';

                                        @endphp


                                        <tr class="hover:bg-gray-50">

                                            <td class="px-4 py-4
                                                       font-semibold">

                                                @switch(
                                                    $model->architecture
                                                )

                                                    @case('seq2seq_lstm')
                                                        Seq2Seq LSTM
                                                        @break

                                                    @case('seq2seq_attention')
                                                        Seq2Seq + Attention
                                                        @break

                                                    @case('transformer')
                                                        Transformer
                                                        @break

                                                    @default
                                                        {{ $model->architecture }}

                                                @endswitch

                                            </td>


                                            <td class="px-4 py-4 text-center">

                                                @switch($model->status)

                                                    @case('draft')

                                                        <span class="rounded-full
                                                                     bg-gray-100
                                                                     px-3 py-1
                                                                     text-xs font-semibold
                                                                     text-gray-700">
                                                            Brouillon
                                                        </span>

                                                        @break


                                                    @case('training')

                                                        <span class="rounded-full
                                                                     bg-blue-100
                                                                     px-3 py-1
                                                                     text-xs font-semibold
                                                                     text-blue-700">
                                                            En cours
                                                        </span>

                                                        @break


                                                    @case('completed')

                                                        <span class="rounded-full
                                                                     bg-green-100
                                                                     px-3 py-1
                                                                     text-xs font-semibold
                                                                     text-green-700">
                                                            Terminé
                                                        </span>

                                                        @break


                                                    @case('failed')

                                                        <span class="rounded-full
                                                                     bg-red-100
                                                                     px-3 py-1
                                                                     text-xs font-semibold
                                                                     text-red-700">
                                                            Échec
                                                        </span>

                                                        @break


                                                    @default

                                                        {{ ucfirst(
                                                            $model->status
                                                        ) }}

                                                @endswitch

                                            </td>


                                            <td class="px-4 py-4
                                                       text-center
                                                       font-semibold">

                                                {{ $model->bleu_score !== null
                                                    ? number_format(
                                                        (float) $model->bleu_score,
                                                        2,
                                                        ',',
                                                        ' '
                                                    )
                                                    : '—'
                                                }}

                                            </td>


                                            <td class="px-4 py-4
                                                       text-center
                                                       font-semibold">

                                                {{ $model->chrf_score !== null
                                                    ? number_format(
                                                        (float) $model->chrf_score,
                                                        2,
                                                        ',',
                                                        ' '
                                                    )
                                                    : '—'
                                                }}

                                            </td>


                                            <td class="px-4 py-4
                                                       text-center
                                                       font-semibold">

                                                {{ $model->ter_score !== null
                                                    ? number_format(
                                                        (float) $model->ter_score,
                                                        2,
                                                        ',',
                                                        ' '
                                                    )
                                                    : '—'
                                                }}

                                            </td>


                                            <td class="px-4 py-4
                                                       text-center">

                                                {{ $model->validation_loss !== null
                                                    ? number_format(
                                                        (float) $model->validation_loss,
                                                        4,
                                                        ',',
                                                        ' '
                                                    )
                                                    : '—'
                                                }}

                                            </td>


                                            <td class="px-4 py-4
                                                       text-center">

                                                {{ $durationFormatted }}

                                            </td>


                                            <td class="px-4 py-4
                                                       text-right">

                                                <a
                                                    href="{{ route(
                                                        'models.show',
                                                        $model
                                                    ) }}"
                                                    class="font-semibold
                                                           text-blue-600
                                                           hover:underline"
                                                >
                                                    Voir
                                                </a>

                                            </td>

                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                    </div>

                </div>

            @empty

                <div class="rounded-2xl
                            border border-gray-200
                            bg-white p-12
                            text-center shadow-sm">

                    <p class="font-semibold text-gray-700">
                        Aucune campagne expérimentale.
                    </p>

                    <p class="mt-2 text-sm text-gray-500">
                        Créez une campagne afin de comparer
                        les architectures KÉLOU sous un
                        protocole commun.
                    </p>

                    <a
                        href="{{ route('campaigns.create') }}"
                        class="mt-5 inline-flex
                               rounded-xl bg-purple-600
                               px-5 py-3
                               text-sm font-semibold
                               text-white
                               hover:bg-purple-700"
                    >
                        Créer la première campagne
                    </a>

                </div>

            @endforelse

        </div>


        {{-- =========================================================
             PAGINATION
        ========================================================== --}}
        @if($campaigns->hasPages())

            <div class="mt-8">
                {{ $campaigns->links() }}
            </div>

        @endif

    </div>

</x-app-layout>