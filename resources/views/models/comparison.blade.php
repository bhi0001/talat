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
                    Comparaison des modèles
                </h1>

                <p class="mt-2 text-gray-500">
                    Analyse comparative des architectures
                    de traduction automatique KÉLOU.
                </p>

            </div>


            {{-- =====================================================
                 ACTIONS
            ====================================================== --}}
            <div class="flex flex-wrap gap-3">

                <a
                    href="{{ route('campaigns.create') }}"
                    class="rounded-xl bg-purple-600
                           px-5 py-3
                           text-sm font-semibold text-white
                           hover:bg-purple-700"
                >
                    Nouvelle campagne
                </a>


                <a
                    href="{{ route('campaigns.index') }}"
                    class="rounded-xl border border-purple-300
                           bg-white px-5 py-3
                           text-sm font-semibold text-purple-700
                           hover:bg-purple-50"
                >
                    Campagnes
                </a>


                <a
                    href="{{ route('models.index') }}"
                    class="rounded-xl border border-gray-300
                           bg-white px-5 py-3
                           text-sm font-semibold text-gray-700
                           hover:bg-gray-50"
                >
                    Retour aux modèles
                </a>

            </div>

        </div>


        {{-- =========================================================
             ABSENCE DE MODÈLES
        ========================================================== --}}
        @if($models->isEmpty())

            <div class="rounded-2xl
                        border border-gray-200
                        bg-white p-10
                        text-center shadow-sm">

                <p class="font-semibold text-gray-700">
                    Aucun modèle terminé n'est disponible.
                </p>

                <p class="mt-2 text-sm text-gray-500">
                    Vous pouvez créer une campagne expérimentale
                    afin de générer des expériences comparables.
                </p>


                <a
                    href="{{ route('campaigns.create') }}"
                    class="mt-6 inline-flex rounded-xl
                           bg-purple-600 px-5 py-3
                           text-sm font-semibold text-white
                           hover:bg-purple-700"
                >
                    Créer une campagne
                </a>

            </div>

        @else


            {{-- =====================================================
                 VALIDITÉ EXPÉRIMENTALE
            ====================================================== --}}

            @if($fairness['is_fair'])

                <div class="mb-8 rounded-2xl
                            border border-green-200
                            bg-green-50 p-5">

                    <div class="flex flex-col gap-4
                                lg:flex-row
                                lg:items-center
                                lg:justify-between">

                        <div>

                            <h2 class="font-bold text-green-800">
                                Comparaison expérimentale homogène
                            </h2>

                            <p class="mt-2 text-sm leading-6
                                      text-green-700">
                                Les expériences utilisent les mêmes
                                conditions principales :
                                dataset, seed, nombre d'epochs
                                et batch size.
                            </p>

                        </div>

                        <a
                            href="{{ route('campaigns.create') }}"
                            class="inline-flex shrink-0
                                   rounded-xl bg-green-700
                                   px-4 py-2
                                   text-sm font-semibold text-white
                                   hover:bg-green-800"
                        >
                            Nouvelle campagne
                        </a>

                    </div>

                </div>

            @else

                <div class="mb-8 rounded-2xl
                            border border-yellow-200
                            bg-yellow-50 p-5">

                    <div class="flex flex-col gap-4
                                lg:flex-row
                                lg:items-start
                                lg:justify-between">

                        <div>

                            <h2 class="font-bold text-yellow-800">
                                Attention : comparaison non totalement homogène
                            </h2>

                            <p class="mt-2 text-sm leading-6
                                      text-yellow-700">
                                Les résultats ci-dessous peuvent être
                                comparés à titre exploratoire, mais une
                                conclusion scientifique définitive exige
                                des conditions expérimentales identiques.
                            </p>

                        </div>


                        <a
                            href="{{ route('campaigns.create') }}"
                            class="inline-flex shrink-0
                                   rounded-xl bg-yellow-600
                                   px-4 py-2
                                   text-sm font-semibold text-white
                                   hover:bg-yellow-700"
                        >
                            Créer une comparaison homogène
                        </a>

                    </div>


                    <div class="mt-4 grid grid-cols-2
                                gap-3 md:grid-cols-4">

                        <div>
                            Dataset :
                            <strong>
                                {{ $fairness['same_dataset']
                                    ? 'identique'
                                    : 'différent'
                                }}
                            </strong>
                        </div>

                        <div>
                            Seed :
                            <strong>
                                {{ $fairness['same_seed']
                                    ? 'identique'
                                    : 'différent'
                                }}
                            </strong>
                        </div>

                        <div>
                            Epochs :
                            <strong>
                                {{ $fairness['same_epochs']
                                    ? 'identiques'
                                    : 'différents'
                                }}
                            </strong>
                        </div>

                        <div>
                            Batch size :
                            <strong>
                                {{ $fairness['same_batch_size']
                                    ? 'identique'
                                    : 'différent'
                                }}
                            </strong>
                        </div>

                    </div>

                </div>

            @endif


            {{-- =====================================================
                 MEILLEURS RÉSULTATS
            ====================================================== --}}

            <div class="grid grid-cols-1 gap-4
                        sm:grid-cols-2 xl:grid-cols-4">

                {{-- BLEU --}}
                <div class="rounded-2xl
                            border border-gray-200
                            bg-white p-5 shadow-sm">

                    <p class="text-sm text-gray-500">
                        Meilleur BLEU ↑
                    </p>

                    <p class="mt-2 text-3xl font-bold
                              text-blue-600">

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
                <div class="rounded-2xl
                            border border-gray-200
                            bg-white p-5 shadow-sm">

                    <p class="text-sm text-gray-500">
                        Meilleur chrF ↑
                    </p>

                    <p class="mt-2 text-3xl font-bold
                              text-green-600">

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
                <div class="rounded-2xl
                            border border-gray-200
                            bg-white p-5 shadow-sm">

                    <p class="text-sm text-gray-500">
                        Meilleur TER ↓
                    </p>

                    <p class="mt-2 text-3xl font-bold
                              text-purple-600">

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
                <div class="rounded-2xl
                            border border-gray-200
                            bg-white p-5 shadow-sm">

                    <p class="text-sm text-gray-500">
                        Meilleure Validation Loss ↓
                    </p>

                    <p class="mt-2 text-3xl font-bold
                              text-gray-900">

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


            {{-- =====================================================
                 TABLEAU COMPARATIF
            ====================================================== --}}

            <div class="mt-8 overflow-hidden
                        rounded-2xl
                        border border-gray-200
                        bg-white shadow-sm">

                <div class="border-b border-gray-200 p-5">

                    <h2 class="text-lg font-bold text-gray-900">
                        Tableau comparatif
                    </h2>

                </div>


                <div class="overflow-x-auto">

                    <table class="min-w-full
                                  divide-y divide-gray-200
                                  text-sm">

                        <thead class="bg-gray-50">

                            <tr>

                                <th class="px-4 py-3 text-left">
                                    Modèle
                                </th>

                                <th class="px-4 py-3 text-left">
                                    Architecture
                                </th>

                                <th class="px-4 py-3 text-center">
                                    Epochs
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

                                <tr class="hover:bg-gray-50">

                                    <td class="px-4 py-4">

                                        <a
                                            href="{{ route(
                                                'models.show',
                                                $model
                                            ) }}"
                                            class="font-semibold
                                                   text-blue-600
                                                   hover:underline"
                                        >
                                            {{ $model->name }}
                                        </a>

                                    </td>


                                    <td class="px-4 py-4">
                                        {{ $model->architecture_label }}
                                    </td>


                                    <td class="px-4 py-4 text-center">
                                        {{ $model->epochs ?? '—' }}
                                    </td>


                                    <td class="px-4 py-4
                                               text-center font-semibold">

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
                                               text-center font-semibold">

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
                                               text-center font-semibold">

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


                                    <td class="px-4 py-4 text-center">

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
                                        {{ $model->duration_formatted }}
                                    </td>


                                    <td class="px-4 py-4 text-center">

                                        @if($model->total_parameters_value)

                                            {{ number_format(
                                                $model->total_parameters_value,
                                                0,
                                                ',',
                                                ' '
                                            ) }}

                                        @else

                                            —

                                        @endif

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            </div>


            {{-- =====================================================
                 GRAPHIQUE BLEU
            ====================================================== --}}

            <div class="mt-8 rounded-2xl
                        border border-gray-200
                        bg-white p-6 shadow-sm">

                <h2 class="text-lg font-bold text-gray-900">
                    Comparaison BLEU ↑
                </h2>

                <div class="mt-6 space-y-5">

                    @foreach($models as $model)

                        @php

                            $bleu = (float) (
                                $model->bleu_score ?? 0
                            );

                            $width = (
                                $maxBleu > 0
                                    ? ($bleu / $maxBleu * 100)
                                    : 0
                            );

                        @endphp


                        <div>

                            <div class="mb-2 flex
                                        justify-between gap-4">

                                <span class="font-medium text-gray-700">
                                    {{ $model->architecture_label }}
                                </span>

                                <strong>
                                    {{ number_format(
                                        $bleu,
                                        2,
                                        ',',
                                        ' '
                                    ) }}
                                </strong>

                            </div>


                            <div class="h-4 overflow-hidden
                                        rounded-full bg-gray-100">

                                <div
                                    class="h-full rounded-full
                                           bg-blue-600"
                                    style="width:
                                        {{ min(
                                            100,
                                            max(0, $width)
                                        ) }}%"
                                ></div>

                            </div>

                        </div>

                    @endforeach

                </div>

            </div>


            {{-- =====================================================
                 GRAPHIQUE chrF
            ====================================================== --}}

            <div class="mt-6 rounded-2xl
                        border border-gray-200
                        bg-white p-6 shadow-sm">

                <h2 class="text-lg font-bold text-gray-900">
                    Comparaison chrF ↑
                </h2>


                <div class="mt-6 space-y-5">

                    @foreach($models as $model)

                        @php

                            $chrf = (float) (
                                $model->chrf_score ?? 0
                            );

                            $width = (
                                $maxChrf > 0
                                    ? ($chrf / $maxChrf * 100)
                                    : 0
                            );

                        @endphp


                        <div>

                            <div class="mb-2 flex
                                        justify-between gap-4">

                                <span class="font-medium text-gray-700">
                                    {{ $model->architecture_label }}
                                </span>

                                <strong>
                                    {{ number_format(
                                        $chrf,
                                        2,
                                        ',',
                                        ' '
                                    ) }}
                                </strong>

                            </div>


                            <div class="h-4 overflow-hidden
                                        rounded-full bg-gray-100">

                                <div
                                    class="h-full rounded-full
                                           bg-green-600"
                                    style="width:
                                        {{ min(
                                            100,
                                            max(0, $width)
                                        ) }}%"
                                ></div>

                            </div>

                        </div>

                    @endforeach

                </div>

            </div>


            {{-- =====================================================
                 INTERPRÉTATION
            ====================================================== --}}

            <div class="mt-6 rounded-2xl
                        border border-blue-200
                        bg-blue-50 p-6">

                <h2 class="font-bold text-blue-900">
                    Lecture scientifique
                </h2>

                <p class="mt-3 text-sm leading-7 text-blue-800">

                    BLEU et chrF doivent être maximisés,
                    tandis que TER, Training Loss et
                    Validation Loss doivent généralement
                    être minimisés.

                    La comparaison des architectures doit
                    cependant être réalisée sous des
                    conditions expérimentales comparables
                    avant de conclure définitivement sur
                    le meilleur modèle.

                </p>


                @if(! $fairness['is_fair'])

                    <div class="mt-5 border-t border-blue-200 pt-5">

                        <p class="font-semibold text-blue-900">
                            Recommandation
                        </p>

                        <p class="mt-2 text-sm leading-6 text-blue-800">
                            Les expériences actuellement affichées
                            n'utilisent pas toutes le même protocole.
                            Créez une campagne expérimentale KÉLOU
                            afin d'entraîner les trois architectures
                            avec les mêmes conditions.
                        </p>


                        <a
                            href="{{ route('campaigns.create') }}"
                            class="mt-4 inline-flex
                                   rounded-xl bg-blue-600
                                   px-5 py-3
                                   text-sm font-semibold text-white
                                   hover:bg-blue-700"
                        >
                            Créer la campagne comparative
                        </a>

                    </div>

                @endif

            </div>

        @endif

    </div>

</x-app-layout>