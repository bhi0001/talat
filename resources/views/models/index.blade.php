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
                    Modèles de traduction
                </h1>

                <p class="mt-2 text-gray-500">
                    Gestion des expériences et des modèles
                    de traduction KÉLOU.
                </p>

            </div>


            {{-- =====================================================
                 ACTIONS
            ====================================================== --}}
            <div class="flex flex-wrap gap-3">

                <a
                    href="{{ route('models.comparison') }}"
                    class="rounded-xl border border-blue-300
                           bg-white px-5 py-3
                           text-sm font-semibold text-blue-700
                           hover:bg-blue-50"
                >
                    Comparer les modèles
                </a>


                <a
                    href="{{ route('models.create') }}"
                    class="rounded-xl bg-blue-600
                           px-5 py-3 text-sm font-semibold
                           text-white hover:bg-blue-700"
                >
                    Nouvelle expérience
                </a>

            </div>

        </div>


        {{-- =========================================================
             MESSAGES
        ========================================================== --}}
        @if(session('success'))

            <div class="mb-6 rounded-xl
                        border border-green-200
                        bg-green-50 p-4 text-green-700">

                {{ session('success') }}

            </div>

        @endif


        @if(session('error'))

            <div class="mb-6 rounded-xl
                        border border-red-200
                        bg-red-50 p-4 text-red-700">

                {{ session('error') }}

            </div>

        @endif


        {{-- =========================================================
             STATISTIQUES
        ========================================================== --}}
        <div class="grid grid-cols-2 gap-4 md:grid-cols-4 xl:grid-cols-7">

            @foreach([
                [
                    'label' => 'Total',
                    'value' => $stats['total']
                ],
                [
                    'label' => 'Brouillons',
                    'value' => $stats['draft']
                ],
                [
                    'label' => 'En attente',
                    'value' => $stats['queued']
                ],
                [
                    'label' => 'En entraînement',
                    'value' => $stats['training']
                ],
                [
                    'label' => 'Terminés',
                    'value' => $stats['completed']
                ],
                [
                    'label' => 'Échecs',
                    'value' => $stats['failed']
                ],
                [
                    'label' => 'Actif',
                    'value' => $stats['active']
                ],
            ] as $stat)

                <div class="rounded-2xl
                            border border-gray-200
                            bg-white p-5 shadow-sm">

                    <p class="text-sm text-gray-500">
                        {{ $stat['label'] }}
                    </p>

                    <p class="mt-2 text-2xl font-bold text-gray-900">
                        {{ number_format(
                            $stat['value'],
                            0,
                            ',',
                            ' '
                        ) }}
                    </p>

                </div>

            @endforeach

        </div>


        {{-- =========================================================
             MEILLEURS SCORES
        ========================================================== --}}
        <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-2">

            {{-- BLEU --}}
            <div class="rounded-2xl
                        border border-gray-200
                        bg-white p-6 shadow-sm">

                <h2 class="font-bold text-gray-900">
                    Meilleur BLEU
                </h2>

                @if($bestBleu)

                    <p class="mt-4 text-2xl
                              font-bold text-blue-600">

                        {{ number_format(
                            $bestBleu->bleu_score,
                            2,
                            ',',
                            ' '
                        ) }}

                    </p>

                    <p class="mt-2 text-sm text-gray-500">

                        {{ $bestBleu->name }}

                        @if($bestBleu->version)
                            {{ $bestBleu->version }}
                        @endif

                    </p>

                @else

                    <p class="mt-4 text-sm text-gray-500">
                        Aucun modèle évalué.
                    </p>

                @endif

            </div>


            {{-- chrF --}}
            <div class="rounded-2xl
                        border border-gray-200
                        bg-white p-6 shadow-sm">

                <h2 class="font-bold text-gray-900">
                    Meilleur chrF
                </h2>

                @if($bestChrf)

                    <p class="mt-4 text-2xl
                              font-bold text-green-600">

                        {{ number_format(
                            $bestChrf->chrf_score,
                            2,
                            ',',
                            ' '
                        ) }}

                    </p>

                    <p class="mt-2 text-sm text-gray-500">

                        {{ $bestChrf->name }}

                        @if($bestChrf->version)
                            {{ $bestChrf->version }}
                        @endif

                    </p>

                @else

                    <p class="mt-4 text-sm text-gray-500">
                        Aucun modèle évalué.
                    </p>

                @endif

            </div>

        </div>


        {{-- =========================================================
             TABLEAU DES EXPÉRIENCES
        ========================================================== --}}
        <div class="mt-8 overflow-hidden rounded-2xl
                    border border-gray-200
                    bg-white shadow-sm">

            <div class="border-b border-gray-200 px-6 py-5">

                <div class="flex flex-col gap-2
                            sm:flex-row sm:items-center
                            sm:justify-between">

                    <div>

                        <h2 class="text-lg font-bold text-gray-900">
                            Expériences
                        </h2>

                        <p class="mt-1 text-sm text-gray-500">
                            Liste des modèles entraînés ou en préparation.
                        </p>

                    </div>


                    @if($stats['completed'] >= 2)

                        <a
                            href="{{ route('models.comparison') }}"
                            class="text-sm font-semibold
                                   text-blue-600
                                   hover:text-blue-800"
                        >
                            Ouvrir la comparaison
                        </a>

                    @endif

                </div>

            </div>


            <div class="overflow-x-auto">

                <table class="min-w-full divide-y divide-gray-200">

                    <thead class="bg-gray-50">

                        <tr>

                            <th class="px-5 py-3 text-left text-xs
                                       font-semibold uppercase
                                       text-gray-500">
                                Modèle
                            </th>

                            <th class="px-5 py-3 text-left text-xs
                                       font-semibold uppercase
                                       text-gray-500">
                                Architecture
                            </th>

                            <th class="px-5 py-3 text-left text-xs
                                       font-semibold uppercase
                                       text-gray-500">
                                Dataset
                            </th>

                            <th class="px-5 py-3 text-right text-xs
                                       font-semibold uppercase
                                       text-gray-500">
                                BLEU
                            </th>

                            <th class="px-5 py-3 text-right text-xs
                                       font-semibold uppercase
                                       text-gray-500">
                                chrF
                            </th>

                            <th class="px-5 py-3 text-right text-xs
                                       font-semibold uppercase
                                       text-gray-500">
                                TER
                            </th>

                            <th class="px-5 py-3 text-left text-xs
                                       font-semibold uppercase
                                       text-gray-500">
                                Statut
                            </th>

                            <th class="px-5 py-3 text-right text-xs
                                       font-semibold uppercase
                                       text-gray-500">
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody class="divide-y divide-gray-100">

                        @forelse($models as $model)

                            <tr class="hover:bg-gray-50">

                                {{-- Modèle --}}
                                <td class="px-5 py-4">

                                    <div class="font-semibold text-gray-900">
                                        {{ $model->name }}
                                    </div>

                                    <div class="text-xs text-gray-500">
                                        {{ $model->version ?? '—' }}
                                    </div>

                                </td>


                                {{-- Architecture --}}
                                <td class="px-5 py-4
                                           text-sm text-gray-700">

                                    @switch($model->architecture)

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


                                {{-- Dataset --}}
                                <td class="px-5 py-4
                                           text-sm text-gray-700">

                                    {{ $model->datasetVersion?->name ?? '—' }}

                                </td>


                                {{-- BLEU --}}
                                <td class="px-5 py-4
                                           text-right text-sm">

                                    {{ $model->bleu_score !== null
                                        ? number_format(
                                            $model->bleu_score,
                                            2,
                                            ',',
                                            ' '
                                        )
                                        : '—'
                                    }}

                                </td>


                                {{-- chrF --}}
                                <td class="px-5 py-4
                                           text-right text-sm">

                                    {{ $model->chrf_score !== null
                                        ? number_format(
                                            $model->chrf_score,
                                            2,
                                            ',',
                                            ' '
                                        )
                                        : '—'
                                    }}

                                </td>


                                {{-- TER --}}
                                <td class="px-5 py-4
                                           text-right text-sm">

                                    {{ $model->ter_score !== null
                                        ? number_format(
                                            $model->ter_score,
                                            2,
                                            ',',
                                            ' '
                                        )
                                        : '—'
                                    }}

                                </td>


                                {{-- Statut --}}
                                <td class="px-5 py-4">

                                    @if($model->is_active)

                                        <span class="rounded-full
                                                     bg-green-100
                                                     px-3 py-1
                                                     text-xs font-semibold
                                                     text-green-700">
                                            ACTIF
                                        </span>

                                    @else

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


                                            @case('queued')

                                                <span class="rounded-full
                                                             bg-amber-100
                                                             px-3 py-1
                                                             text-xs font-semibold
                                                             text-amber-700">
                                                    En attente
                                                </span>

                                                @break


                                            @case('training')

                                                <span class="rounded-full
                                                             bg-blue-100
                                                             px-3 py-1
                                                             text-xs font-semibold
                                                             text-blue-700">
                                                    En entraînement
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

                                                <span class="rounded-full
                                                             bg-gray-100
                                                             px-3 py-1
                                                             text-xs font-semibold
                                                             text-gray-700">

                                                    {{ ucfirst(
                                                        $model->status
                                                    ) }}

                                                </span>

                                        @endswitch

                                    @endif

                                </td>


                                {{-- Action --}}
                                <td class="px-5 py-4 text-right">

                                    <a
                                        href="{{ route(
                                            'models.show',
                                            $model
                                        ) }}"
                                        class="text-sm font-semibold
                                               text-blue-600
                                               hover:text-blue-800"
                                    >
                                        Voir
                                    </a>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="8"
                                    class="px-6 py-12
                                           text-center text-gray-500"
                                >
                                    Aucun modèle enregistré.
                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>


            {{-- =====================================================
                 PAGINATION
            ====================================================== --}}
            @if($models->hasPages())

                <div class="border-t
                            border-gray-200
                            px-6 py-4">

                    {{ $models->links() }}

                </div>

            @endif

        </div>

    </div>

</x-app-layout>