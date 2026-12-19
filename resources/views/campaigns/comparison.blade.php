<x-app-layout>

    <div class="mx-auto max-w-7xl">

        {{-- =========================================================
             EN-TÊTE
        ========================================================== --}}
        <div class="mb-8 flex flex-col gap-4
                    lg:flex-row lg:items-center
                    lg:justify-between">

            <div>

                <h1 class="text-3xl font-bold text-gray-900">
                    Résultats de la campagne expérimentale
                </h1>

                <p class="mt-2 text-gray-500">
                    Comparaison scientifique des architectures
                    entraînées dans la campagne
                    <strong>{{ $campaign->name }}</strong>.
                </p>

            </div>

            <div class="flex flex-wrap gap-3">

                <a
                    href="{{ route('campaigns.index') }}"
                    class="rounded-xl border border-gray-300
                           bg-white px-5 py-3
                           text-sm font-semibold text-gray-700
                           hover:bg-gray-50"
                >
                    Retour aux campagnes
                </a>

                <a
                    href="{{ route('models.comparison') }}"
                    class="rounded-xl border border-blue-300
                           bg-white px-5 py-3
                           text-sm font-semibold text-blue-700
                           hover:bg-blue-50"
                >
                    Comparaison globale
                </a>

            </div>

        </div>


        {{-- =========================================================
             PROTOCOLE
        ========================================================== --}}
        <div class="rounded-2xl border border-gray-200
                    bg-white p-6 shadow-sm">

            <div class="flex flex-col gap-4
                        lg:flex-row lg:items-start
                        lg:justify-between">

                <div>

                    <h2 class="text-xl font-bold text-gray-900">
                        {{ $campaign->name }}
                    </h2>

                    <p class="mt-2 text-sm text-gray-500">
                        Dataset :
                        <strong>
                            {{ $campaign->datasetVersion?->name ?? '—' }}
                        </strong>
                    </p>

                </div>

                @if($homogeneous)

                    <span class="rounded-full bg-green-100
                                 px-4 py-2
                                 text-sm font-semibold text-green-700">
                        Protocole homogène
                    </span>

                @else

                    <span class="rounded-full bg-yellow-100
                                 px-4 py-2
                                 text-sm font-semibold text-yellow-700">
                        Protocole non totalement homogène
                    </span>

                @endif

            </div>


            <div class="mt-6 grid grid-cols-2 gap-4
                        md:grid-cols-4 xl:grid-cols-8">

                <div>
                    <p class="text-xs uppercase text-gray-400">
                        Epochs
                    </p>
                    <p class="mt-1 font-semibold">
                        {{ $campaign->epochs }}
                    </p>
                </div>

                <div>
                    <p class="text-xs uppercase text-gray-400">
                        Batch
                    </p>
                    <p class="mt-1 font-semibold">
                        {{ $campaign->batch_size }}
                    </p>
                </div>

                <div>
                    <p class="text-xs uppercase text-gray-400">
                        Learning rate
                    </p>
                    <p class="mt-1 font-semibold">
                        {{ $campaign->learning_rate }}
                    </p>
                </div>

                <div>
                    <p class="text-xs uppercase text-gray-400">
                        Seed
                    </p>
                    <p class="mt-1 font-semibold">
                        {{ $campaign->seed }}
                    </p>
                </div>

                <div>
                    <p class="text-xs uppercase text-gray-400">
                        Embedding
                    </p>
                    <p class="mt-1 font-semibold">
                        {{ $campaign->embedding_dim }}
                    </p>
                </div>

                <div>
                    <p class="text-xs uppercase text-gray-400">
                        Hidden
                    </p>
                    <p class="mt-1 font-semibold">
                        {{ $campaign->hidden_dim }}
                    </p>
                </div>

                <div>
                    <p class="text-xs uppercase text-gray-400">
                        Couches
                    </p>
                    <p class="mt-1 font-semibold">
                        {{ $campaign->num_layers }}
                    </p>
                </div>

                <div>
                    <p class="text-xs uppercase text-gray-400">
                        Têtes
                    </p>
                    <p class="mt-1 font-semibold">
                        {{ $campaign->num_heads }}
                    </p>
                </div>

            </div>

        </div>


        {{-- =========================================================
             PROGRESSION
        ========================================================== --}}
        <div class="mt-6 rounded-2xl border border-gray-200
                    bg-white p-6 shadow-sm">

            <div class="flex items-center justify-between">

                <div>

                    <h2 class="font-bold text-gray-900">
                        Progression
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        {{ $completedCount }}
                        /
                        {{ $totalModels }}
                        expériences terminées
                    </p>

                </div>

                <strong class="text-2xl text-blue-600">
                    {{ $progress }} %
                </strong>

            </div>

            <div class="mt-4 h-3 overflow-hidden
                        rounded-full bg-gray-100">

                <div
                    class="h-full rounded-full bg-blue-600"
                    style="width: {{ $progress }}%"
                ></div>

            </div>

            <div class="mt-4 flex flex-wrap gap-4
                        text-xs text-gray-500">

                <span>
                    Brouillons :
                    <strong>{{ $draftCount }}</strong>
                </span>

                <span>
                    En attente :
                    <strong>{{ $queuedCount ?? 0 }}</strong>
                </span>

                <span>
                    En entraînement :
                    <strong>{{ $trainingCount }}</strong>
                </span>

                <span>
                    Terminés :
                    <strong>{{ $completedCount }}</strong>
                </span>

                <span>
                    Échecs :
                    <strong>{{ $failedCount }}</strong>
                </span>

            </div>

        </div>


        {{-- =========================================================
             MEILLEURS RÉSULTATS
        ========================================================== --}}
        <div class="mt-6 grid grid-cols-1 gap-4
                    sm:grid-cols-2 xl:grid-cols-4">

            {{-- BLEU --}}
            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Meilleur BLEU ↑
                </p>

                <p class="mt-2 text-3xl font-bold text-blue-600">

                    {{ $bestBleu
                        ? number_format(
                            (float) $bestBleu->bleu_score,
                            2,
                            ',',
                            ' '
                        )
                        : '—'
                    }}

                </p>

                <p class="mt-2 text-sm text-gray-500">
                    {{ $bestBleu?->name ?? '—' }}
                </p>

            </div>


            {{-- chrF --}}
            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Meilleur chrF ↑
                </p>

                <p class="mt-2 text-3xl font-bold text-green-600">

                    {{ $bestChrf
                        ? number_format(
                            (float) $bestChrf->chrf_score,
                            2,
                            ',',
                            ' '
                        )
                        : '—'
                    }}

                </p>

                <p class="mt-2 text-sm text-gray-500">
                    {{ $bestChrf?->name ?? '—' }}
                </p>

            </div>


            {{-- TER --}}
            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Meilleur TER ↓
                </p>

                <p class="mt-2 text-3xl font-bold text-purple-600">

                    {{ $bestTer
                        ? number_format(
                            (float) $bestTer->ter_score,
                            2,
                            ',',
                            ' '
                        )
                        : '—'
                    }}

                </p>

                <p class="mt-2 text-sm text-gray-500">
                    {{ $bestTer?->name ?? '—' }}
                </p>

            </div>


            {{-- Validation Loss --}}
            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Meilleure Val Loss ↓
                </p>

                <p class="mt-2 text-3xl font-bold text-gray-900">

                    {{ $bestValidationLoss
                        ? number_format(
                            (float) $bestValidationLoss
                                ->validation_loss,
                            4,
                            ',',
                            ' '
                        )
                        : '—'
                    }}

                </p>

                <p class="mt-2 text-sm text-gray-500">
                    {{ $bestValidationLoss?->name ?? '—' }}
                </p>

            </div>

        </div>


        {{-- =========================================================
             TABLEAU SCIENTIFIQUE
        ========================================================== --}}
        <div class="mt-8 overflow-hidden rounded-2xl
                    border border-gray-200
                    bg-white shadow-sm">

            <div class="border-b border-gray-200 p-5">

                <h2 class="text-lg font-bold text-gray-900">
                    Comparaison scientifique
                </h2>

            </div>

            <div class="overflow-x-auto">

                <table class="min-w-full divide-y
                              divide-gray-200 text-sm">

                    <thead class="bg-gray-50">

                        <tr>

                            <th class="px-4 py-3 text-left">
                                Architecture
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
                                Train Loss ↓
                            </th>

                            <th class="px-4 py-3 text-center">
                                Val Loss ↓
                            </th>

                            <th class="px-4 py-3 text-center">
                                Durée
                            </th>

                            <th class="px-4 py-3 text-center">
                                Paramètres
                            </th>

                        </tr>

                    </thead>


                    <tbody class="divide-y divide-gray-100">

                        @foreach($models as $model)

                            @php

                                $duration = (int) (
                                    $model->training_duration_seconds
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

                                $seconds = (
                                    $duration % 60
                                );

                                $durationFormatted = sprintf(
                                    '%02d:%02d:%02d',
                                    $hours,
                                    $minutes,
                                    $seconds
                                );

                                $parameters = data_get(
                                    $model->metrics,
                                    'total_parameters'
                                );

                            @endphp

                            <tr class="hover:bg-gray-50">

                                <td class="px-4 py-4 font-semibold">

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


                                <td class="px-4 py-4 text-center
                                           {{ $bestBleu?->id === $model->id
                                                ? 'font-bold text-blue-600'
                                                : ''
                                           }}">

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


                                <td class="px-4 py-4 text-center
                                           {{ $bestChrf?->id === $model->id
                                                ? 'font-bold text-green-600'
                                                : ''
                                           }}">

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


                                <td class="px-4 py-4 text-center
                                           {{ $bestTer?->id === $model->id
                                                ? 'font-bold text-purple-600'
                                                : ''
                                           }}">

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


                                <td class="px-4 py-4 text-center">

                                    {{ $model->training_loss !== null
                                        ? number_format(
                                            (float) $model->training_loss,
                                            4,
                                            ',',
                                            ' '
                                        )
                                        : '—'
                                    }}

                                </td>


                                <td class="px-4 py-4 text-center
                                           {{ $bestValidationLoss?->id === $model->id
                                                ? 'font-bold text-gray-900'
                                                : ''
                                           }}">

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


                                <td class="px-4 py-4 text-center">
                                    {{ $durationFormatted }}
                                </td>


                                <td class="px-4 py-4 text-center">

                                    {{ $parameters !== null
                                        ? number_format(
                                            (int) $parameters,
                                            0,
                                            ',',
                                            ' '
                                        )
                                        : '—'
                                    }}

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        </div>


        {{-- =========================================================
             CLASSEMENTS
        ========================================================== --}}
        <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-3">

            {{-- BLEU --}}
            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

                <h2 class="font-bold text-gray-900">
                    Classement BLEU
                </h2>

                <div class="mt-5 space-y-4">

                    @foreach($bleuRanking as $index => $model)

                        <div class="flex items-center justify-between">

                            <span>
                                {{ $index + 1 }}.
                                {{ $model->architecture }}
                            </span>

                            <strong>
                                {{ number_format(
                                    (float) $model->bleu_score,
                                    2,
                                    ',',
                                    ' '
                                ) }}
                            </strong>

                        </div>

                    @endforeach

                </div>

            </div>


            {{-- chrF --}}
            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

                <h2 class="font-bold text-gray-900">
                    Classement chrF
                </h2>

                <div class="mt-5 space-y-4">

                    @foreach($chrfRanking as $index => $model)

                        <div class="flex items-center justify-between">

                            <span>
                                {{ $index + 1 }}.
                                {{ $model->architecture }}
                            </span>

                            <strong>
                                {{ number_format(
                                    (float) $model->chrf_score,
                                    2,
                                    ',',
                                    ' '
                                ) }}
                            </strong>

                        </div>

                    @endforeach

                </div>

            </div>


            {{-- TER --}}
            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

                <h2 class="font-bold text-gray-900">
                    Classement TER
                </h2>

                <div class="mt-5 space-y-4">

                    @foreach($terRanking as $index => $model)

                        <div class="flex items-center justify-between">

                            <span>
                                {{ $index + 1 }}.
                                {{ $model->architecture }}
                            </span>

                            <strong>
                                {{ number_format(
                                    (float) $model->ter_score,
                                    2,
                                    ',',
                                    ' '
                                ) }}
                            </strong>

                        </div>

                    @endforeach

                </div>

            </div>

        </div>


        {{-- =========================================================
             EFFICACITÉ
        ========================================================== --}}
        <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">

            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

                <p class="text-sm text-gray-500">
                    Modèle le plus rapide
                </p>

                <p class="mt-2 text-xl font-bold text-gray-900">
                    {{ $fastestModel?->name ?? '—' }}
                </p>

                @if($fastestModel)

                    <p class="mt-2 text-sm text-gray-500">
                        {{ number_format(
                            (int) $fastestModel
                                ->training_duration_seconds,
                            0,
                            ',',
                            ' '
                        ) }}
                        secondes
                    </p>

                @endif

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

                <p class="text-sm text-gray-500">
                    Modèle le plus compact
                </p>

                <p class="mt-2 text-xl font-bold text-gray-900">
                    {{ $smallestModel?->name ?? '—' }}
                </p>

                @if($smallestModel)

                    <p class="mt-2 text-sm text-gray-500">

                        {{ number_format(
                            (int) data_get(
                                $smallestModel->metrics,
                                'total_parameters'
                            ),
                            0,
                            ',',
                            ' '
                        ) }}

                        paramètres

                    </p>

                @endif

            </div>

        </div>


        {{-- =========================================================
             ANALYSE SCIENTIFIQUE AUTOMATIQUE
        ========================================================== --}}
        <div class="mt-8 rounded-2xl
                    border border-blue-200
                    bg-blue-50 p-6">

            <h2 class="text-lg font-bold text-blue-900">
                Analyse scientifique automatique
            </h2>

            <div class="mt-4 space-y-4
                        text-sm leading-7 text-blue-800">

                @if($homogeneous)

                    <p>
                        Les expériences de cette campagne utilisent
                        un protocole expérimental commun.
                        La comparaison des architectures peut donc
                        être interprétée de manière plus rigoureuse
                        que les expériences exploratoires réalisées
                        avec des configurations différentes.
                    </p>

                @else

                    <p>
                        Certaines conditions expérimentales diffèrent
                        entre les expériences. Les résultats doivent
                        donc être interprétés avec prudence.
                    </p>

                @endif


                @if($bestBleu && $bestChrf)

                    <p>

                        L'architecture

                        <strong>
                            {{ $bestBleu->architecture }}
                        </strong>

                        obtient le meilleur BLEU avec

                        <strong>
                            {{ number_format(
                                (float) $bestBleu->bleu_score,
                                2,
                                ',',
                                ' '
                            ) }}
                        </strong>

                        @if($bestBleu->id === $bestChrf->id)

                            et également le meilleur chrF avec

                            <strong>
                                {{ number_format(
                                    (float) $bestChrf->chrf_score,
                                    2,
                                    ',',
                                    ' '
                                ) }}
                            </strong>.

                        @else

                            tandis que le meilleur chrF est obtenu
                            par

                            <strong>
                                {{ $bestChrf->architecture }}
                            </strong>.

                        @endif

                    </p>

                @endif


                @if($bestTer)

                    <p>

                        Le meilleur TER est obtenu par

                        <strong>
                            {{ $bestTer->architecture }}
                        </strong>

                        avec

                        <strong>
                            {{ number_format(
                                (float) $bestTer->ter_score,
                                2,
                                ',',
                                ' '
                            ) }}
                        </strong>.

                        Comme TER doit être minimisé, ce résultat
                        indique que cette architecture requiert
                        moins d'opérations d'édition pour se
                        rapprocher des traductions de référence.

                    </p>

                @endif


                @if($bestValidationLoss)

                    <p>

                        La plus faible Validation Loss est obtenue
                        par

                        <strong>
                            {{ $bestValidationLoss->architecture }}
                        </strong>

                        avec

                        <strong>
                            {{ number_format(
                                (float) $bestValidationLoss
                                    ->validation_loss,
                                4,
                                ',',
                                ' '
                            ) }}
                        </strong>.

                    </p>

                @endif


                @if(
                    $bestBleu
                    && $bestChrf
                    && $bestValidationLoss
                    && $bestBleu->id === $bestChrf->id
                    && $bestBleu->id === $bestValidationLoss->id
                )

                    <p class="font-semibold text-blue-900">

                        Globalement, cette architecture présente
                        le meilleur compromis sur plusieurs
                        indicateurs majeurs de la campagne.
                        Cette conclusion ne signifie toutefois pas
                        qu'elle domine nécessairement toutes les
                        métriques, notamment TER.

                    </p>

                @endif

            </div>

        </div>

    </div>

</x-app-layout>