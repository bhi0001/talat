<x-app-layout>

    <div class="mx-auto max-w-7xl">

        {{-- ============================================================
             EN-TÊTE
        ============================================================ --}}

        <div class="mb-8 flex flex-col gap-4
                    lg:flex-row lg:items-end lg:justify-between">

            <div>

                <h1 class="text-3xl font-bold text-gray-900">
                    Tableau de bord
                </h1>

                <p class="mt-2 text-gray-500">
                    Vue générale de la plateforme scientifique KÉLOU :
                    corpus, datasets, modèles et traduction.
                </p>

            </div>


            <div class="flex flex-wrap gap-3">

                <a
                    href="{{ route('translate.index') }}"
                    class="rounded-xl bg-blue-600
                           px-5 py-2.5 text-sm font-semibold
                           text-white hover:bg-blue-700"
                >
                    Traduire
                </a>

                <a
                    href="{{ route('statistics.index') }}"
                    class="rounded-xl border border-gray-300
                           bg-white px-5 py-2.5
                           text-sm font-semibold text-gray-700
                           hover:bg-gray-50"
                >
                    Statistiques
                </a>

            </div>

        </div>


        {{-- ============================================================
             CORPUS
        ============================================================ --}}

        <div class="grid grid-cols-1 gap-6
                    sm:grid-cols-2 xl:grid-cols-4">


            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

                <p class="text-sm font-medium text-gray-500">
                    Total des paires
                </p>

                <p class="mt-3 text-3xl font-black text-gray-900">
                    {{ number_format(
                        $totalEntries,
                        0,
                        ',',
                        ' '
                    ) }}
                </p>

                <p class="mt-3 text-xs text-gray-400">
                    Corpus parallèle KÉLOU
                </p>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

                <p class="text-sm font-medium text-gray-500">
                    Paires validées
                </p>

                <p class="mt-3 text-3xl font-black text-green-600">
                    {{ number_format(
                        $validatedEntries,
                        0,
                        ',',
                        ' '
                    ) }}
                </p>

                <p class="mt-3 text-xs font-medium text-green-600">
                    {{ number_format(
                        $validatedPercentage,
                        1,
                        ',',
                        ' '
                    ) }} %
                    du corpus
                </p>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

                <p class="text-sm font-medium text-gray-500">
                    En attente
                </p>

                <p class="mt-3 text-3xl font-black text-yellow-600">
                    {{ number_format(
                        $pendingEntries,
                        0,
                        ',',
                        ' '
                    ) }}
                </p>

                <p class="mt-3 text-xs font-medium text-yellow-600">
                    {{ number_format(
                        $pendingPercentage,
                        1,
                        ',',
                        ' '
                    ) }} %
                    à examiner
                </p>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

                <p class="text-sm font-medium text-gray-500">
                    Qualité moyenne
                </p>

                <p class="mt-3 text-3xl font-black text-purple-600">
                    {{ number_format(
                        (float) ($qualityAverage ?? 0),
                        2,
                        ',',
                        ' '
                    ) }}
                </p>

                <p class="mt-3 text-xs text-gray-400">
                    Score moyen du corpus
                </p>

            </div>

        </div>


        {{-- ============================================================
             MODÈLE ACTIF + DATASET
        ============================================================ --}}

        <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-2">


            {{-- Modèle actif --}}

            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

                <div class="flex items-start justify-between gap-4">

                    <div>

                        <h2 class="text-lg font-bold text-gray-900">
                            Modèle actif
                        </h2>

                        <p class="mt-1 text-sm text-gray-500">
                            Modèle actuellement utilisé pour la traduction.
                        </p>

                    </div>


                    @if($activeModel)

                        <span class="rounded-full bg-green-100
                                     px-3 py-1 text-xs font-semibold
                                     text-green-700">
                            Actif
                        </span>

                    @endif

                </div>


                @if($activeModel)

                    <div class="mt-6">

                        <p class="text-xl font-bold text-gray-900">
                            {{ $activeModel->name }}
                        </p>

                        <p class="mt-1 text-sm text-gray-500">
                            {{ strtoupper(
                                str_replace(
                                    '_',
                                    ' ',
                                    $activeModel->architecture
                                )
                            ) }}
                        </p>

                    </div>


                    <div class="mt-6 grid grid-cols-3 gap-4">

                        <div class="rounded-xl bg-blue-50 p-4">

                            <p class="text-xs font-semibold uppercase
                                      text-blue-500">
                                BLEU
                            </p>

                            <p class="mt-2 text-xl font-bold text-blue-900">
                                {{ $activeModel->bleu_score !== null
                                    ? number_format(
                                        (float) $activeModel->bleu_score,
                                        2,
                                        ',',
                                        ' '
                                    )
                                    : '—'
                                }}
                            </p>

                        </div>


                        <div class="rounded-xl bg-green-50 p-4">

                            <p class="text-xs font-semibold uppercase
                                      text-green-500">
                                chrF
                            </p>

                            <p class="mt-2 text-xl font-bold text-green-900">
                                {{ $activeModel->chrf_score !== null
                                    ? number_format(
                                        (float) $activeModel->chrf_score,
                                        2,
                                        ',',
                                        ' '
                                    )
                                    : '—'
                                }}
                            </p>

                        </div>


                        <div class="rounded-xl bg-red-50 p-4">

                            <p class="text-xs font-semibold uppercase
                                      text-red-500">
                                TER
                            </p>

                            <p class="mt-2 text-xl font-bold text-red-900">
                                {{ $activeModel->ter_score !== null
                                    ? number_format(
                                        (float) $activeModel->ter_score,
                                        2,
                                        ',',
                                        ' '
                                    )
                                    : '—'
                                }}
                            </p>

                        </div>

                    </div>


                    <div class="mt-5">

                        <a
                            href="{{ route(
                                'models.show',
                                $activeModel
                            ) }}"
                            class="text-sm font-semibold text-blue-600
                                   hover:text-blue-800"
                        >
                            Voir les détails du modèle →
                        </a>

                    </div>

                @else

                    <div class="mt-6 rounded-xl bg-yellow-50 p-4
                                text-sm text-yellow-700">
                        Aucun modèle actif disponible.
                    </div>

                @endif

            </div>


            {{-- Dataset --}}

            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

                <h2 class="text-lg font-bold text-gray-900">
                    Dataset courant
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Dernière version préparée pour les expériences.
                </p>


                @if($latestDataset)

                    <div class="mt-6">

                        <p class="text-xl font-bold text-gray-900">
                            {{ $latestDataset->name }}
                        </p>

                        <p class="mt-1 text-sm text-gray-500">
                            {{ number_format(
                                $latestDataset->total_entries,
                                0,
                                ',',
                                ' '
                            ) }}
                            paires
                        </p>

                    </div>


                    <div class="mt-6 grid grid-cols-3 gap-4">

                        <div class="rounded-xl bg-gray-50 p-4">

                            <p class="text-xs uppercase text-gray-400">
                                Train
                            </p>

                            <p class="mt-2 text-lg font-bold text-gray-900">
                                {{ number_format(
                                    $latestDataset->train_count,
                                    0,
                                    ',',
                                    ' '
                                ) }}
                            </p>

                        </div>


                        <div class="rounded-xl bg-gray-50 p-4">

                            <p class="text-xs uppercase text-gray-400">
                                Validation
                            </p>

                            <p class="mt-2 text-lg font-bold text-gray-900">
                                {{ number_format(
                                    $latestDataset->validation_count,
                                    0,
                                    ',',
                                    ' '
                                ) }}
                            </p>

                        </div>


                        <div class="rounded-xl bg-gray-50 p-4">

                            <p class="text-xs uppercase text-gray-400">
                                Test
                            </p>

                            <p class="mt-2 text-lg font-bold text-gray-900">
                                {{ number_format(
                                    $latestDataset->test_count,
                                    0,
                                    ',',
                                    ' '
                                ) }}
                            </p>

                        </div>

                    </div>


                    <div class="mt-5">

                        <a
                            href="{{ route('datasets.index') }}"
                            class="text-sm font-semibold text-blue-600
                                   hover:text-blue-800"
                        >
                            Gérer les datasets →
                        </a>

                    </div>

                @else

                    <div class="mt-6 rounded-xl bg-yellow-50 p-4
                                text-sm text-yellow-700">
                        Aucune version de dataset disponible.
                    </div>

                @endif

            </div>

        </div>


        {{-- ============================================================
             CONFIGURATION SCIENTIFIQUE
        ============================================================ --}}

        <div class="mt-8 rounded-2xl border border-gray-200
                    bg-white p-6 shadow-sm">

            <div class="flex flex-col gap-3
                        md:flex-row md:items-center md:justify-between">

                <div>

                    <h2 class="text-lg font-bold text-gray-900">
                        Configuration scientifique actuelle
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Valeurs par défaut utilisées pour les futures expériences.
                    </p>

                </div>


                <a
                    href="{{ route('settings.index') }}"
                    class="text-sm font-semibold text-blue-600
                           hover:text-blue-800"
                >
                    Modifier les paramètres →
                </a>

            </div>


            <div class="mt-6 grid grid-cols-1 gap-6
                        md:grid-cols-2 xl:grid-cols-4">


                {{-- Dataset --}}

                <div class="rounded-xl bg-gray-50 p-5">

                    <p class="font-bold text-gray-900">
                        Dataset
                    </p>

                    <div class="mt-4 space-y-2 text-sm text-gray-600">

                        <p>
                            Train :
                            <strong>
                                {{ number_format(
                                    $datasetSettings['train_ratio'] * 100,
                                    0
                                ) }} %
                            </strong>
                        </p>

                        <p>
                            Validation :
                            <strong>
                                {{ number_format(
                                    $datasetSettings['validation_ratio'] * 100,
                                    0
                                ) }} %
                            </strong>
                        </p>

                        <p>
                            Test :
                            <strong>
                                {{ number_format(
                                    $datasetSettings['test_ratio'] * 100,
                                    0
                                ) }} %
                            </strong>
                        </p>

                        <p>
                            Seed :
                            <strong>
                                {{ $datasetSettings['seed'] }}
                            </strong>
                        </p>

                    </div>

                </div>


                {{-- Tokenisation --}}

                <div class="rounded-xl bg-gray-50 p-5">

                    <p class="font-bold text-gray-900">
                        Tokenisation
                    </p>

                    <div class="mt-4 space-y-2 text-sm text-gray-600">

                        <p>
                            Type :
                            <strong>
                                {{ $tokenizerSettings['type'] }}
                            </strong>
                        </p>

                        <p>
                            Vocab. source :
                            <strong>
                                {{ number_format(
                                    $tokenizerSettings[
                                        'source_vocab_size'
                                    ],
                                    0,
                                    ',',
                                    ' '
                                ) }}
                            </strong>
                        </p>

                        <p>
                            Vocab. cible :
                            <strong>
                                {{ number_format(
                                    $tokenizerSettings[
                                        'target_vocab_size'
                                    ],
                                    0,
                                    ',',
                                    ' '
                                ) }}
                            </strong>
                        </p>

                    </div>

                </div>


                {{-- Entraînement --}}

                <div class="rounded-xl bg-gray-50 p-5">

                    <p class="font-bold text-gray-900">
                        Entraînement
                    </p>

                    <div class="mt-4 space-y-2 text-sm text-gray-600">

                        <p>
                            Epochs :
                            <strong>
                                {{ $trainingSettings['epochs'] }}
                            </strong>
                        </p>

                        <p>
                            Batch :
                            <strong>
                                {{ $trainingSettings['batch_size'] }}
                            </strong>
                        </p>

                        <p>
                            Learning rate :
                            <strong>
                                {{ $trainingSettings['learning_rate'] }}
                            </strong>
                        </p>

                        <p>
                            Embedding :
                            <strong>
                                {{ $trainingSettings['embedding_dim'] }}
                            </strong>
                        </p>

                    </div>

                </div>


                {{-- Inférence --}}

                <div class="rounded-xl bg-gray-50 p-5">

                    <p class="font-bold text-gray-900">
                        Inférence
                    </p>

                    <div class="mt-4 space-y-2 text-sm text-gray-600">

                        <p>
                            Décodage :
                            <strong>
                                {{ strtoupper(
                                    $inferenceSettings['decoding']
                                ) }}
                            </strong>
                        </p>

                        <p>
                            Beam size :
                            <strong>
                                {{ $inferenceSettings['beam_size'] }}
                            </strong>
                        </p>

                        <p>
                            Length penalty :
                            <strong>
                                {{ $inferenceSettings['length_penalty'] }}
                            </strong>
                        </p>

                        <p>
                            No-repeat :
                            <strong>
                                {{ $inferenceSettings[
                                    'no_repeat_ngram_size'
                                ] }}
                            </strong>
                        </p>

                    </div>

                </div>

            </div>

        </div>


        {{-- ============================================================
             ACTIVITÉ IA
        ============================================================ --}}

        <div class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4">

            <div class="rounded-xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-xs uppercase text-gray-400">
                    Modèles
                </p>

                <p class="mt-2 text-2xl font-bold text-gray-900">
                    {{ $modelCount }}
                </p>

            </div>


            <div class="rounded-xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-xs uppercase text-gray-400">
                    Modèles terminés
                </p>

                <p class="mt-2 text-2xl font-bold text-green-600">
                    {{ $completedModels }}
                </p>

            </div>


            <div class="rounded-xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-xs uppercase text-gray-400">
                    Campagnes
                </p>

                <p class="mt-2 text-2xl font-bold text-gray-900">
                    {{ $campaignCount }}
                </p>

            </div>


            <div class="rounded-xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-xs uppercase text-gray-400">
                    Traductions
                </p>

                <p class="mt-2 text-2xl font-bold text-blue-600">
                    {{ $translationCount }}
                </p>

            </div>

        </div>


        {{-- ============================================================
             DOMAINES + ÉTAT DU CORPUS
        ============================================================ --}}

        <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-3">


            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm xl:col-span-2">

                <h2 class="text-lg font-bold text-gray-900">
                    Répartition par domaine
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Principaux domaines représentés dans le corpus.
                </p>


                <div class="mt-6 space-y-5">

                    @forelse($domains->take(10) as $domain)

                        <div>

                            <div class="flex items-center
                                        justify-between text-sm">

                                <span class="font-medium text-gray-700">

                                    {{ $domain->domain
                                        ? ucfirst(
                                            str_replace(
                                                '_',
                                                ' ',
                                                $domain->domain
                                            )
                                        )
                                        : 'Non classé'
                                    }}

                                </span>

                                <span class="font-bold text-gray-900">

                                    {{ number_format(
                                        $domain->total,
                                        0,
                                        ',',
                                        ' '
                                    ) }}

                                </span>

                            </div>


                            <div class="mt-2 h-2.5 overflow-hidden
                                        rounded-full bg-gray-100">

                                <div
                                    class="h-full rounded-full bg-blue-600"
                                    style="width:
                                        {{ min(
                                            100,
                                            $domain->bar_percentage
                                        ) }}%"
                                ></div>

                            </div>

                        </div>

                    @empty

                        <p class="text-sm text-gray-500">
                            Aucun domaine disponible.
                        </p>

                    @endforelse

                </div>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

                <h2 class="text-lg font-bold text-gray-900">
                    État du corpus
                </h2>


                @foreach([
                    [
                        'label' => 'Validé',
                        'value' => $validatedPercentage,
                        'bar' => 'bg-green-500',
                    ],
                    [
                        'label' => 'En attente',
                        'value' => $pendingPercentage,
                        'bar' => 'bg-yellow-500',
                    ],
                    [
                        'label' => 'Rejeté',
                        'value' => $rejectedPercentage,
                        'bar' => 'bg-red-500',
                    ],
                ] as $status)

                    <div class="mt-6">

                        <div class="flex justify-between text-sm">

                            <span class="font-medium text-gray-600">
                                {{ $status['label'] }}
                            </span>

                            <strong>
                                {{ number_format(
                                    $status['value'],
                                    1,
                                    ',',
                                    ' '
                                ) }} %
                            </strong>

                        </div>


                        <div class="mt-2 h-3 overflow-hidden
                                    rounded-full bg-gray-100">

                            <div
                                class="h-full rounded-full
                                       {{ $status['bar'] }}"
                                style="width:
                                    {{ min(
                                        100,
                                        $status['value']
                                    ) }}%"
                            ></div>

                        </div>

                    </div>

                @endforeach

            </div>

        </div>


        {{-- ============================================================
             TRADUCTIONS RÉCENTES
        ============================================================ --}}

        <div class="mt-8 rounded-2xl border border-gray-200
                    bg-white shadow-sm">

            <div class="flex items-center justify-between
                        border-b border-gray-200 px-6 py-5">

                <div>

                    <h2 class="text-lg font-bold text-gray-900">
                        Traductions récentes
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Dernières traductions réalisées avec KÉLOU.
                    </p>

                </div>


                <a
                    href="{{ route('translate.history') }}"
                    class="text-sm font-semibold text-blue-600
                           hover:text-blue-800"
                >
                    Historique →
                </a>

            </div>


            <div class="divide-y divide-gray-100">

                @forelse($recentTranslations as $history)

                    <div class="grid gap-3 px-6 py-5
                                md:grid-cols-2">

                        <div>

                            <p class="text-xs uppercase text-gray-400">
                                Source
                            </p>

                            <p class="mt-1 text-sm text-gray-800">
                                {{ $history->source_text }}
                            </p>

                        </div>


                        <div>

                            <p class="text-xs uppercase text-gray-400">
                                Français
                            </p>

                            <p class="mt-1 text-sm font-medium
                                      text-gray-900">
                                {{ $history->translated_text }}
                            </p>

                        </div>

                    </div>

                @empty

                    <div class="px-6 py-8 text-sm text-gray-500">
                        Aucune traduction récente.
                    </div>

                @endforelse

            </div>

        </div>


        {{-- ============================================================
             IMPORTS RÉCENTS
        ============================================================ --}}

        <div class="mt-8 rounded-2xl border border-gray-200
                    bg-white shadow-sm">

            <div class="border-b border-gray-200 px-6 py-5">

                <h2 class="text-lg font-bold text-gray-900">
                    Derniers imports
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Historique récent des fichiers importés.
                </p>

            </div>


            <div class="overflow-x-auto">

                <table class="min-w-full divide-y divide-gray-200">

                    <thead class="bg-gray-50">

                        <tr>

                            <th class="px-6 py-4 text-left
                                       text-xs font-semibold uppercase
                                       text-gray-500">
                                Fichier
                            </th>

                            <th class="px-6 py-4 text-left
                                       text-xs font-semibold uppercase
                                       text-gray-500">
                                Total
                            </th>

                            <th class="px-6 py-4 text-left
                                       text-xs font-semibold uppercase
                                       text-gray-500">
                                Importées
                            </th>

                            <th class="px-6 py-4 text-left
                                       text-xs font-semibold uppercase
                                       text-gray-500">
                                Doublons
                            </th>

                            <th class="px-6 py-4 text-left
                                       text-xs font-semibold uppercase
                                       text-gray-500">
                                Rejetées
                            </th>

                            <th class="px-6 py-4 text-left
                                       text-xs font-semibold uppercase
                                       text-gray-500">
                                Statut
                            </th>

                        </tr>

                    </thead>


                    <tbody class="divide-y divide-gray-100">

                        @forelse($recentImports as $import)

                            <tr>

                                <td class="px-6 py-4 text-sm
                                           font-medium text-gray-800">
                                    {{ $import->filename }}
                                </td>

                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ number_format(
                                        $import->total_rows,
                                        0,
                                        ',',
                                        ' '
                                    ) }}
                                </td>

                                <td class="px-6 py-4 text-sm text-green-600">
                                    {{ number_format(
                                        $import->imported_rows,
                                        0,
                                        ',',
                                        ' '
                                    ) }}
                                </td>

                                <td class="px-6 py-4 text-sm text-yellow-600">
                                    {{ number_format(
                                        $import->duplicate_rows,
                                        0,
                                        ',',
                                        ' '
                                    ) }}
                                </td>

                                <td class="px-6 py-4 text-sm text-red-600">
                                    {{ number_format(
                                        $import->rejected_rows,
                                        0,
                                        ',',
                                        ' '
                                    ) }}
                                </td>

                                <td class="px-6 py-4">

                                    <span
                                        class="rounded-full px-3 py-1
                                               text-xs font-semibold
                                               {{
                                                   $import->status === 'completed'
                                                       ? 'bg-green-100 text-green-700'
                                                       : (
                                                           $import->status === 'failed'
                                                               ? 'bg-red-100 text-red-700'
                                                               : 'bg-yellow-100 text-yellow-700'
                                                       )
                                               }}"
                                    >
                                        {{ ucfirst(
                                            $import->status
                                        ) }}
                                    </span>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="6"
                                    class="px-6 py-8 text-center
                                           text-sm text-gray-500"
                                >
                                    Aucun import récent.
                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</x-app-layout>