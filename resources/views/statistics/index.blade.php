<x-app-layout>

    <div class="mx-auto max-w-7xl">

        {{-- =========================================================
             EN-TÊTE
        ========================================================== --}}
        <div class="mb-8 flex flex-col gap-4
                    lg:flex-row lg:items-end lg:justify-between">

            <div>

                <h1 class="text-3xl font-bold text-gray-900">
                    Statistiques scientifiques KÉLOU
                </h1>

                <p class="mt-2 max-w-4xl text-gray-500">
                    Analyse quantitative du corpus, préparation des datasets,
                    paramètres expérimentaux et performances des modèles
                    de traduction arabe tchadien romanisé → français.
                </p>

            </div>


            <div class="flex flex-wrap gap-3">

                <a
                    href="{{ route('models.comparison') }}"
                    class="rounded-xl border border-blue-200
                           bg-white px-5 py-2.5
                           text-sm font-semibold text-blue-700
                           hover:bg-blue-50"
                >
                    Comparer les modèles
                </a>

                <a
                    href="{{ route('settings.index') }}"
                    class="rounded-xl bg-blue-600
                           px-5 py-2.5
                           text-sm font-semibold text-white
                           hover:bg-blue-700"
                >
                    Paramètres
                </a>

            </div>

        </div>


        {{-- =========================================================
             INDICATEURS GÉNÉRAUX
        ========================================================== --}}
        <div class="grid grid-cols-2 gap-5 lg:grid-cols-6">

            @php
                $cards = [
                    [
                        'label' => 'Total du corpus',
                        'value' => $general['total'],
                        'class' => 'text-gray-900',
                    ],
                    [
                        'label' => 'Validées',
                        'value' => $general['validated'],
                        'class' => 'text-green-600',
                    ],
                    [
                        'label' => 'En attente',
                        'value' => $general['pending'],
                        'class' => 'text-yellow-600',
                    ],
                    [
                        'label' => 'Rejetées',
                        'value' => $general['rejected'],
                        'class' => 'text-red-600',
                    ],
                    [
                        'label' => 'Qualité moyenne',
                        'value' => number_format(
                            $general['avg_quality'],
                            1,
                            ',',
                            ' '
                        ),
                        'class' => 'text-blue-600',
                        'formatted' => true,
                    ],
                    [
                        'label' => 'Entrées enrichies',
                        'value' => $general['enriched'],
                        'class' => 'text-purple-600',
                    ],
                ];
            @endphp


            @foreach($cards as $card)

                <div class="rounded-2xl border border-gray-200
                            bg-white p-5 shadow-sm">

                    <p class="text-sm text-gray-500">
                        {{ $card['label'] }}
                    </p>

                    <p class="mt-2 text-2xl font-bold
                              {{ $card['class'] }}">

                        @if($card['formatted'] ?? false)

                            {{ $card['value'] }}

                        @else

                            {{ number_format(
                                $card['value'],
                                0,
                                ',',
                                ' '
                            ) }}

                        @endif

                    </p>

                </div>

            @endforeach

        </div>



        {{-- =========================================================
             INTÉGRITÉ DU CORPUS / ANTI-DOUBLONS
        ========================================================== --}}
        <section class="mt-8 rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

            <div class="flex flex-col gap-4
                        lg:flex-row lg:items-center lg:justify-between">

                <div>

                    <h2 class="text-lg font-bold text-gray-900">
                        Intégrité du corpus
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Vérification automatique de l’unicité canonique
                        des paires KÉLOU et de la cohérence des empreintes
                        <code class="rounded bg-gray-100 px-1.5 py-0.5">
                            pair_hash
                        </code>.
                    </p>

                </div>


                @if($general['pair_hash_integrity_ok'] ?? false)

                    <span class="inline-flex items-center gap-2 rounded-full
                                 bg-green-100 px-4 py-2 text-sm font-semibold
                                 text-green-700">
                        ✓ Intégrité OK
                    </span>

                @else

                    <span class="inline-flex items-center gap-2 rounded-full
                                 bg-red-100 px-4 py-2 text-sm font-semibold
                                 text-red-700">
                        ⚠ Intégrité à vérifier
                    </span>

                @endif

            </div>


            <div class="mt-6 grid grid-cols-2 gap-5
                        md:grid-cols-3 xl:grid-cols-6">

                <div class="rounded-xl bg-gray-50 p-5">

                    <p class="text-xs font-semibold uppercase text-gray-500">
                        Corpus total
                    </p>

                    <p class="mt-2 text-2xl font-bold text-gray-900">
                        {{ number_format(
                            $general['total'] ?? 0,
                            0,
                            ',',
                            ' '
                        ) }}
                    </p>

                </div>


                <div class="rounded-xl bg-blue-50 p-5">

                    <p class="text-xs font-semibold uppercase text-blue-500">
                        Paires uniques
                    </p>

                    <p class="mt-2 text-2xl font-bold text-blue-900">
                        {{ number_format(
                            $general['unique_pairs'] ?? 0,
                            0,
                            ',',
                            ' '
                        ) }}
                    </p>

                </div>


                <div class="rounded-xl bg-green-50 p-5">

                    <p class="text-xs font-semibold uppercase text-green-500">
                        Hash valides
                    </p>

                    <p class="mt-2 text-2xl font-bold text-green-900">
                        {{ number_format(
                            max(
                                0,
                                ($general['total'] ?? 0)
                                - ($general['missing_pair_hashes'] ?? 0)
                            ),
                            0,
                            ',',
                            ' '
                        ) }}
                    </p>

                </div>


                <div class="rounded-xl
                            {{ ($general['missing_pair_hashes'] ?? 0) === 0
                                ? 'bg-green-50'
                                : 'bg-red-50' }}
                            p-5">

                    <p class="text-xs font-semibold uppercase
                              {{ ($general['missing_pair_hashes'] ?? 0) === 0
                                  ? 'text-green-500'
                                  : 'text-red-500' }}">
                        Hash manquants
                    </p>

                    <p class="mt-2 text-2xl font-bold
                              {{ ($general['missing_pair_hashes'] ?? 0) === 0
                                  ? 'text-green-900'
                                  : 'text-red-900' }}">
                        {{ number_format(
                            $general['missing_pair_hashes'] ?? 0,
                            0,
                            ',',
                            ' '
                        ) }}
                    </p>

                </div>


                <div class="rounded-xl
                            {{ ($general['pair_hash_collision_groups'] ?? 0) === 0
                                ? 'bg-green-50'
                                : 'bg-red-50' }}
                            p-5">

                    <p class="text-xs font-semibold uppercase
                              {{ ($general['pair_hash_collision_groups'] ?? 0) === 0
                                  ? 'text-green-500'
                                  : 'text-red-500' }}">
                        Collisions
                    </p>

                    <p class="mt-2 text-2xl font-bold
                              {{ ($general['pair_hash_collision_groups'] ?? 0) === 0
                                  ? 'text-green-900'
                                  : 'text-red-900' }}">
                        {{ number_format(
                            $general['pair_hash_collision_groups'] ?? 0,
                            0,
                            ',',
                            ' '
                        ) }}
                    </p>

                </div>


                <div class="rounded-xl bg-purple-50 p-5">

                    <p class="text-xs font-semibold uppercase text-purple-500">
                        Entrées enrichies
                    </p>

                    <p class="mt-2 text-2xl font-bold text-purple-900">
                        {{ number_format(
                            $general['enriched'] ?? 0,
                            0,
                            ',',
                            ' '
                        ) }}
                    </p>

                </div>

            </div>


            <div class="mt-6 rounded-xl
                        {{ ($general['pair_hash_integrity_ok'] ?? false)
                            ? 'border border-green-200 bg-green-50'
                            : 'border border-red-200 bg-red-50' }}
                        p-4">

                @if($general['pair_hash_integrity_ok'] ?? false)

                    <p class="text-sm font-semibold text-green-800">
                        Le corpus principal est cohérent :
                        le nombre de paires canoniques uniques correspond
                        au nombre total d’entrées et aucune collision
                        <code>pair_hash</code> n’est détectée.
                    </p>

                @else

                    <p class="text-sm font-semibold text-red-800">
                        Une anomalie d’intégrité a été détectée.
                        Vérifiez les hash manquants et les collisions avant
                        de générer un nouveau dataset d’entraînement.
                    </p>

                @endif

            </div>

        </section>


        {{-- =========================================================
             HISTORIQUE DES IMPORTS / DOUBLONS BLOQUÉS
        ========================================================== --}}
        <section class="mt-8 rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

            <div class="flex flex-col gap-3
                        md:flex-row md:items-center md:justify-between">

                <div>

                    <h2 class="text-lg font-bold text-gray-900">
                        Imports et doublons bloqués
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Historique des lignes analysées lors des imports.
                        Les doublons ci-dessous sont des doublons
                        <strong>détectés et refusés</strong> au fil du temps ;
                        ils ne représentent pas des doublons présents dans
                        le corpus actuel.
                    </p>

                </div>

                <div class="rounded-full bg-blue-50 px-4 py-2
                            text-sm font-semibold text-blue-700">
                    {{ number_format(
                        $imports['count'] ?? 0,
                        0,
                        ',',
                        ' '
                    ) }}
                    import(s)
                </div>

            </div>


            <div class="mt-6 grid grid-cols-2 gap-5
                        md:grid-cols-4 xl:grid-cols-8">

                @foreach([
                    'Lignes analysées' => $imports['total_rows'] ?? 0,
                    'Importées' => $imports['imported_rows'] ?? 0,
                    'Doublons bloqués' => $imports['duplicate_rows'] ?? 0,
                    'Rejetées' => $imports['rejected_rows'] ?? 0,
                    'Terminés' => $imports['completed'] ?? 0,
                    'Échoués' => $imports['failed'] ?? 0,
                    'En cours' => $imports['processing'] ?? 0,
                    'Candidats enrich.' => $enrichment['candidates'] ?? 0,
                ] as $label => $value)

                    <div class="rounded-xl bg-gray-50 p-4">

                        <p class="text-xs text-gray-500">
                            {{ $label }}
                        </p>

                        <p class="mt-2 text-xl font-bold text-gray-900">
                            {{ number_format(
                                $value,
                                0,
                                ',',
                                ' '
                            ) }}
                        </p>

                    </div>

                @endforeach

            </div>


            <div class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-3">

                <div class="rounded-xl border border-blue-200
                            bg-blue-50 p-5">

                    <p class="text-sm font-semibold text-blue-800">
                        Taux d’acceptation
                    </p>

                    <p class="mt-2 text-3xl font-bold text-blue-700">
                        {{ number_format(
                            $imports['acceptance_rate'] ?? 0,
                            2,
                            ',',
                            ' '
                        ) }} %
                    </p>

                </div>


                <div class="rounded-xl border border-yellow-200
                            bg-yellow-50 p-5">

                    <p class="text-sm font-semibold text-yellow-800">
                        Taux de doublons détectés
                    </p>

                    <p class="mt-2 text-3xl font-bold text-yellow-700">
                        {{ number_format(
                            $imports['duplicate_rate'] ?? 0,
                            2,
                            ',',
                            ' '
                        ) }} %
                    </p>

                </div>


                <div class="rounded-xl border border-red-200
                            bg-red-50 p-5">

                    <p class="text-sm font-semibold text-red-800">
                        Taux de rejet
                    </p>

                    <p class="mt-2 text-3xl font-bold text-red-700">
                        {{ number_format(
                            $imports['rejection_rate'] ?? 0,
                            2,
                            ',',
                            ' '
                        ) }} %
                    </p>

                </div>

            </div>


            @if(($recentImports ?? collect())->isNotEmpty())

                <div class="mt-8 overflow-hidden rounded-xl
                            border border-gray-200">

                    <div class="border-b border-gray-200
                                bg-gray-50 px-5 py-4">

                        <h3 class="font-bold text-gray-900">
                            Imports récents
                        </h3>

                    </div>


                    <div class="overflow-x-auto">

                        <table class="min-w-full divide-y divide-gray-200">

                            <thead class="bg-gray-50">

                                <tr>

                                    <th class="px-5 py-3 text-left
                                               text-xs font-semibold uppercase
                                               text-gray-500">
                                        Fichier
                                    </th>

                                    <th class="px-5 py-3 text-right
                                               text-xs font-semibold uppercase
                                               text-gray-500">
                                        Lignes
                                    </th>

                                    <th class="px-5 py-3 text-right
                                               text-xs font-semibold uppercase
                                               text-gray-500">
                                        Importées
                                    </th>

                                    <th class="px-5 py-3 text-right
                                               text-xs font-semibold uppercase
                                               text-gray-500">
                                        Doublons
                                    </th>

                                    <th class="px-5 py-3 text-right
                                               text-xs font-semibold uppercase
                                               text-gray-500">
                                        Rejetées
                                    </th>

                                    <th class="px-5 py-3 text-center
                                               text-xs font-semibold uppercase
                                               text-gray-500">
                                        État
                                    </th>

                                </tr>

                            </thead>


                            <tbody class="divide-y divide-gray-100">

                                @foreach($recentImports as $import)

                                    <tr class="hover:bg-gray-50">

                                        <td class="px-5 py-3 text-sm text-gray-700">
                                            {{ $import->filename ?? '—' }}
                                        </td>

                                        <td class="px-5 py-3 text-right text-sm
                                                   text-gray-700">
                                            {{ number_format(
                                                $import->total_rows ?? 0,
                                                0,
                                                ',',
                                                ' '
                                            ) }}
                                        </td>

                                        <td class="px-5 py-3 text-right text-sm
                                                   font-semibold text-green-700">
                                            {{ number_format(
                                                $import->imported_rows ?? 0,
                                                0,
                                                ',',
                                                ' '
                                            ) }}
                                        </td>

                                        <td class="px-5 py-3 text-right text-sm
                                                   font-semibold text-yellow-700">
                                            {{ number_format(
                                                $import->duplicate_rows ?? 0,
                                                0,
                                                ',',
                                                ' '
                                            ) }}
                                        </td>

                                        <td class="px-5 py-3 text-right text-sm
                                                   font-semibold text-red-700">
                                            {{ number_format(
                                                $import->rejected_rows ?? 0,
                                                0,
                                                ',',
                                                ' '
                                            ) }}
                                        </td>

                                        <td class="px-5 py-3 text-center">

                                            <span class="rounded-full px-3 py-1
                                                         text-xs font-semibold
                                                         {{
                                                             $import->status === 'completed'
                                                                 ? 'bg-green-100 text-green-700'
                                                                 : (
                                                                     $import->status === 'failed'
                                                                         ? 'bg-red-100 text-red-700'
                                                                         : 'bg-blue-100 text-blue-700'
                                                                 )
                                                         }}">
                                                {{ ucfirst($import->status ?? 'inconnu') }}
                                            </span>

                                        </td>

                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                </div>

            @endif

        </section>


        {{-- =========================================================
             NOTIONS ET MÉTRIQUES
        ========================================================== --}}
        <div class="mt-8 rounded-2xl border border-blue-200
                    bg-blue-50 p-6">

            <h2 class="text-lg font-bold text-blue-900">
                Comprendre les principaux indicateurs
            </h2>

            <p class="mt-2 text-sm leading-6 text-blue-800">
                Ces définitions facilitent l’interprétation des résultats
                expérimentaux affichés dans KÉLOU.
            </p>


            <div class="mt-6 grid grid-cols-1 gap-5
                        md:grid-cols-2 xl:grid-cols-4">

                <div class="rounded-xl bg-white p-5">

                    <p class="font-bold text-gray-900">
                        BLEU
                    </p>

                    <p class="mt-2 text-sm leading-6 text-gray-600">
                        Mesure la proximité entre la traduction générée et
                        une ou plusieurs traductions de référence à partir
                        de correspondances de groupes de mots.
                        Plus le score est élevé, meilleure est généralement
                        la correspondance.
                    </p>

                </div>


                <div class="rounded-xl bg-white p-5">

                    <p class="font-bold text-gray-900">
                        chrF
                    </p>

                    <p class="mt-2 text-sm leading-6 text-gray-600">
                        Mesure la similarité au niveau des caractères.
                        Cette métrique est particulièrement utile lorsque
                        les variantes morphologiques ou orthographiques
                        sont importantes.
                    </p>

                </div>


                <div class="rounded-xl bg-white p-5">

                    <p class="font-bold text-gray-900">
                        TER
                    </p>

                    <p class="mt-2 text-sm leading-6 text-gray-600">
                        Translation Edit Rate estime le nombre de modifications
                        nécessaires pour transformer la traduction produite
                        en traduction de référence. Ici, un score plus faible
                        est préférable.
                    </p>

                </div>


                <div class="rounded-xl bg-white p-5">

                    <p class="font-bold text-gray-900">
                        SentencePiece / BPE
                    </p>

                    <p class="mt-2 text-sm leading-6 text-gray-600">
                        Tokenisation en sous-unités permettant de mieux gérer
                        les mots rares, les variations d’écriture et les
                        éléments absents d’un vocabulaire purement word-level.
                    </p>

                </div>

            </div>

        </div>


        {{-- =========================================================
             MODÈLE ACTIF + DATASET
        ========================================================== --}}
        <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-2">

            {{-- Modèle actif --}}
            <section class="rounded-2xl border border-gray-200
                            bg-white p-6 shadow-sm">

                <div class="flex items-start justify-between gap-4">

                    <div>

                        <h2 class="text-lg font-bold text-gray-900">
                            Modèle de traduction actif
                        </h2>

                        <p class="mt-1 text-sm text-gray-500">
                            Modèle actuellement utilisé par le module Traduction.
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
                            Architecture :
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
                            Voir l’expérience complète →
                        </a>

                    </div>

                @else

                    <div class="mt-6 rounded-xl bg-yellow-50 p-4
                                text-sm text-yellow-700">
                        Aucun modèle terminé et actif.
                    </div>

                @endif

            </section>


            {{-- Dataset --}}
            <section class="rounded-2xl border border-gray-200
                            bg-white p-6 shadow-sm">

                <h2 class="text-lg font-bold text-gray-900">
                    Dataset le plus récent
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Version la plus récente enregistrée dans KÉLOU.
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
                            · seed {{ $latestDataset->seed }}
                        </p>

                    </div>


                    <div class="mt-6 grid grid-cols-3 gap-4">

                        <div class="rounded-xl bg-blue-50 p-4">

                            <p class="text-xs uppercase text-blue-500">
                                Train
                            </p>

                            <p class="mt-2 text-lg font-bold text-blue-900">
                                {{ number_format(
                                    $latestDataset->train_count,
                                    0,
                                    ',',
                                    ' '
                                ) }}
                            </p>

                            <p class="mt-1 text-xs text-blue-700">
                                {{ number_format(
                                    (float) $latestDataset->train_ratio * 100,
                                    2,
                                    ',',
                                    ' '
                                ) }} %
                            </p>

                        </div>


                        <div class="rounded-xl bg-green-50 p-4">

                            <p class="text-xs uppercase text-green-500">
                                Validation
                            </p>

                            <p class="mt-2 text-lg font-bold text-green-900">
                                {{ number_format(
                                    $latestDataset->validation_count,
                                    0,
                                    ',',
                                    ' '
                                ) }}
                            </p>

                            <p class="mt-1 text-xs text-green-700">
                                {{ number_format(
                                    (float) $latestDataset->validation_ratio * 100,
                                    2,
                                    ',',
                                    ' '
                                ) }} %
                            </p>

                        </div>


                        <div class="rounded-xl bg-purple-50 p-4">

                            <p class="text-xs uppercase text-purple-500">
                                Test
                            </p>

                            <p class="mt-2 text-lg font-bold text-purple-900">
                                {{ number_format(
                                    $latestDataset->test_count,
                                    0,
                                    ',',
                                    ' '
                                ) }}
                            </p>

                            <p class="mt-1 text-xs text-purple-700">
                                {{ number_format(
                                    (float) $latestDataset->test_ratio * 100,
                                    2,
                                    ',',
                                    ' '
                                ) }} %
                            </p>

                        </div>

                    </div>


                    <div class="mt-5">

                        <a
                            href="{{ route('datasets.index') }}"
                            class="text-sm font-semibold text-blue-600
                                   hover:text-blue-800"
                        >
                            Voir les datasets →
                        </a>

                    </div>

                @else

                    <div class="mt-6 rounded-xl bg-yellow-50 p-4
                                text-sm text-yellow-700">
                        Aucun dataset disponible.
                    </div>

                @endif

            </section>

        </div>


        {{-- =========================================================
             PARAMÈTRES SCIENTIFIQUES
        ========================================================== --}}
        <section class="mt-8 rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

            <div class="flex flex-col gap-3
                        md:flex-row md:items-center md:justify-between">

                <div>

                    <h2 class="text-lg font-bold text-gray-900">
                        Paramètres scientifiques par défaut
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Valeurs appliquées lors de la création des futures
                        expériences. Les anciennes expériences conservent
                        leurs propres paramètres.
                    </p>

                </div>


                <a
                    href="{{ route('settings.index') }}"
                    class="text-sm font-semibold text-blue-600
                           hover:text-blue-800"
                >
                    Modifier →
                </a>

            </div>


            <div class="mt-6 grid grid-cols-1 gap-5
                        md:grid-cols-2 xl:grid-cols-4">

                {{-- Dataset --}}
                <div class="rounded-xl bg-gray-50 p-5">

                    <p class="font-bold text-gray-900">
                        Répartition Dataset
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        Séparation entre apprentissage, validation et test.
                    </p>

                    <div class="mt-4 space-y-2 text-sm text-gray-600">

                        <p>
                            Train :
                            <strong>
                                {{ $scientificSettings['dataset']['train_ratio'] * 100 }} %
                            </strong>
                        </p>

                        <p>
                            Validation :
                            <strong>
                                {{ $scientificSettings['dataset']['validation_ratio'] * 100 }} %
                            </strong>
                        </p>

                        <p>
                            Test :
                            <strong>
                                {{ $scientificSettings['dataset']['test_ratio'] * 100 }} %
                            </strong>
                        </p>

                        <p>
                            Seed :
                            <strong>
                                {{ $scientificSettings['dataset']['seed'] }}
                            </strong>
                        </p>

                    </div>

                </div>


                {{-- Tokenisation --}}
                <div class="rounded-xl bg-gray-50 p-5">

                    <p class="font-bold text-gray-900">
                        Tokenisation
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        Transformation du texte en unités exploitables
                        par le réseau neuronal.
                    </p>

                    <div class="mt-4 space-y-2 text-sm text-gray-600">

                        <p>
                            Type :
                            <strong>
                                {{ $scientificSettings['tokenizer']['type'] }}
                            </strong>
                        </p>

                        <p>
                            Vocabulaire source :
                            <strong>
                                {{ number_format(
                                    $scientificSettings['tokenizer']['source_vocab_size'],
                                    0,
                                    ',',
                                    ' '
                                ) }}
                            </strong>
                        </p>

                        <p>
                            Vocabulaire cible :
                            <strong>
                                {{ number_format(
                                    $scientificSettings['tokenizer']['target_vocab_size'],
                                    0,
                                    ',',
                                    ' '
                                ) }}
                            </strong>
                        </p>

                    </div>

                </div>


                {{-- Training --}}
                <div class="rounded-xl bg-gray-50 p-5">

                    <p class="font-bold text-gray-900">
                        Entraînement
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        Hyperparamètres contrôlant l’apprentissage
                        du modèle.
                    </p>

                    <div class="mt-4 space-y-2 text-sm text-gray-600">

                        <p>
                            Epochs :
                            <strong>
                                {{ $scientificSettings['training']['epochs'] }}
                            </strong>
                        </p>

                        <p>
                            Batch size :
                            <strong>
                                {{ $scientificSettings['training']['batch_size'] }}
                            </strong>
                        </p>

                        <p>
                            Learning rate :
                            <strong>
                                {{ $scientificSettings['training']['learning_rate'] }}
                            </strong>
                        </p>

                        <p>
                            Embedding :
                            <strong>
                                {{ $scientificSettings['training']['embedding_dim'] }}
                            </strong>
                        </p>

                        <p>
                            Hidden / FF :
                            <strong>
                                {{ $scientificSettings['training']['hidden_dim'] }}
                            </strong>
                        </p>

                        <p>
                            Layers / Heads :
                            <strong>
                                {{ $scientificSettings['training']['num_layers'] }}
                                /
                                {{ $scientificSettings['training']['num_heads'] }}
                            </strong>
                        </p>

                        <p>
                            Dropout :
                            <strong>
                                {{ $scientificSettings['training']['dropout'] }}
                            </strong>
                        </p>

                    </div>

                </div>


                {{-- Inference --}}
                <div class="rounded-xl bg-gray-50 p-5">

                    <p class="font-bold text-gray-900">
                        Inférence
                    </p>

                    <p class="mt-1 text-xs text-gray-500">
                        Paramètres utilisés pour produire une traduction.
                    </p>

                    <div class="mt-4 space-y-2 text-sm text-gray-600">

                        <p>
                            Décodage :
                            <strong>
                                {{ strtoupper(
                                    $scientificSettings['inference']['decoding']
                                ) }}
                            </strong>
                        </p>

                        <p>
                            Beam size :
                            <strong>
                                {{ $scientificSettings['inference']['beam_size'] }}
                            </strong>
                        </p>

                        <p>
                            Length penalty :
                            <strong>
                                {{ $scientificSettings['inference']['length_penalty'] }}
                            </strong>
                        </p>

                        <p>
                            No-repeat n-gram :
                            <strong>
                                {{ $scientificSettings['inference']['no_repeat_ngram_size'] }}
                            </strong>
                        </p>

                        <p>
                            Longueur max. :
                            <strong>
                                {{ $scientificSettings['inference']['max_translation_length'] }}
                            </strong>
                        </p>

                    </div>

                </div>

            </div>

        </section>


        {{-- =========================================================
             COMPARAISON DES MEILLEURS MODÈLES
        ========================================================== --}}
        <section class="mt-8 overflow-hidden rounded-2xl
                        border border-gray-200 bg-white shadow-sm">

            <div class="flex flex-col gap-3 border-b border-gray-200
                        px-6 py-5 md:flex-row
                        md:items-center md:justify-between">

                <div>

                    <h2 class="text-lg font-bold text-gray-900">
                        Performances des modèles
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Modèles terminés classés principalement selon BLEU.
                    </p>

                </div>


                <a
                    href="{{ route('models.comparison') }}"
                    class="text-sm font-semibold text-blue-600
                           hover:text-blue-800"
                >
                    Analyse complète →
                </a>

            </div>


            <div class="overflow-x-auto">

                <table class="min-w-full divide-y divide-gray-200">

                    <thead class="bg-gray-50">

                        <tr>

                            <th class="px-5 py-4 text-left
                                       text-xs font-semibold uppercase
                                       text-gray-500">
                                Modèle
                            </th>

                            <th class="px-5 py-4 text-left
                                       text-xs font-semibold uppercase
                                       text-gray-500">
                                Architecture
                            </th>

                            <th class="px-5 py-4 text-right
                                       text-xs font-semibold uppercase
                                       text-gray-500">
                                BLEU ↑
                            </th>

                            <th class="px-5 py-4 text-right
                                       text-xs font-semibold uppercase
                                       text-gray-500">
                                chrF ↑
                            </th>

                            <th class="px-5 py-4 text-right
                                       text-xs font-semibold uppercase
                                       text-gray-500">
                                TER ↓
                            </th>

                            <th class="px-5 py-4 text-center
                                       text-xs font-semibold uppercase
                                       text-gray-500">
                                État
                            </th>

                        </tr>

                    </thead>


                    <tbody class="divide-y divide-gray-100">

                        @forelse($bestModels as $model)

                            <tr class="hover:bg-gray-50">

                                <td class="px-5 py-4">

                                    <div class="font-medium text-gray-900">
                                        {{ $model->name }}
                                    </div>

                                    <div class="mt-1 text-xs text-gray-400">
                                        #{{ $model->id }}
                                        · {{ $model->version }}
                                    </div>

                                </td>


                                <td class="px-5 py-4 text-sm text-gray-600">

                                    {{ strtoupper(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $model->architecture
                                        )
                                    ) }}

                                </td>


                                <td class="px-5 py-4 text-right
                                           text-sm font-bold text-blue-600">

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


                                <td class="px-5 py-4 text-right
                                           text-sm font-bold text-green-600">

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


                                <td class="px-5 py-4 text-right
                                           text-sm font-bold text-red-600">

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


                                <td class="px-5 py-4 text-center">

                                    @if($model->is_active)

                                        <span class="rounded-full bg-green-100
                                                     px-3 py-1 text-xs font-semibold
                                                     text-green-700">
                                            Actif
                                        </span>

                                    @else

                                        <span class="rounded-full bg-gray-100
                                                     px-3 py-1 text-xs font-semibold
                                                     text-gray-600">
                                            Terminé
                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="6"
                                    class="px-6 py-10 text-center
                                           text-sm text-gray-500"
                                >
                                    Aucun résultat de modèle disponible.
                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </section>


        {{-- =========================================================
             SYNTHÈSE LONGUEURS + RENFORCEMENT
        ========================================================== --}}
        <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-2">

            <section class="rounded-2xl border border-gray-200
                            bg-white p-6 shadow-sm">

                <h2 class="text-lg font-bold text-gray-900">
                    Longueur des phrases sources
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Nombre de mots observés dans les phrases arabes
                    tchadiennes romanisées.
                </p>


                <div class="mt-5 space-y-3">

                    @foreach([
                        '1_4' => '1–4 mots',
                        '5_7' => '5–7 mots',
                        '8_15' => '8–15 mots',
                        '16_25' => '16–25 mots',
                        '26_40' => '26–40 mots',
                        'over_40' => 'Plus de 40 mots',
                    ] as $key => $label)

                        <div class="flex justify-between">

                            <span class="text-gray-600">
                                {{ $label }}
                            </span>

                            <strong>
                                {{ number_format(
                                    $lengths[$key],
                                    0,
                                    ',',
                                    ' '
                                ) }}
                            </strong>

                        </div>

                    @endforeach

                </div>

            </section>


            <section class="rounded-2xl border border-gray-200
                            bg-white p-6 shadow-sm">

                <h2 class="text-lg font-bold text-gray-900">
                    Renforcement du corpus
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    État du processus d’enrichissement du corpus KÉLOU.
                </p>


                <div class="mt-5 space-y-3">

                    @foreach([
                        'Sources' => $enrichment['sources'],
                        'Lots' => $enrichment['batches'],
                        'Total candidats' => $enrichment['candidates'],
                        'Validés' => $enrichment['validated'],
                        'En attente' => $enrichment['pending'],
                        'Rejetés' => $enrichment['rejected'],
                        'Doublons' => $enrichment['duplicates'],
                    ] as $label => $value)

                        <div class="flex justify-between">

                            <span class="text-gray-600">
                                {{ $label }}
                            </span>

                            <strong>
                                {{ number_format(
                                    $value,
                                    0,
                                    ',',
                                    ' '
                                ) }}
                            </strong>

                        </div>

                    @endforeach

                </div>

            </section>

        </div>



        {{-- =========================================================
             LOTS D'ENRICHISSEMENT RÉCENTS
        ========================================================== --}}
        <section class="mt-8 rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

            <div class="flex flex-col gap-3
                        md:flex-row md:items-center md:justify-between">

                <div>

                    <h2 class="text-lg font-bold text-gray-900">
                        Suivi des lots d’enrichissement
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Bilan des données candidates ajoutées par les
                        procédures d’enrichissement manuel, CSV et vocal.
                    </p>

                </div>

                <div class="rounded-full bg-purple-50 px-4 py-2
                            text-sm font-semibold text-purple-700">
                    {{ number_format(
                        $enrichment['batches'] ?? 0,
                        0,
                        ',',
                        ' '
                    ) }}
                    lot(s)
                </div>

            </div>


            <div class="mt-6 grid grid-cols-2 gap-5 md:grid-cols-4">

                @foreach([
                    'Lignes analysées' => $batchTotals['total_rows'] ?? 0,
                    'Acceptées' => $batchTotals['accepted_rows'] ?? 0,
                    'Doublons' => $batchTotals['duplicate_rows'] ?? 0,
                    'Rejetées' => $batchTotals['rejected_rows'] ?? 0,
                ] as $label => $value)

                    <div class="rounded-xl bg-gray-50 p-5">

                        <p class="text-sm text-gray-500">
                            {{ $label }}
                        </p>

                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            {{ number_format(
                                $value,
                                0,
                                ',',
                                ' '
                            ) }}
                        </p>

                    </div>

                @endforeach

            </div>


            <div class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2">

                <div class="rounded-xl border border-purple-200
                            bg-purple-50 p-5">

                    <p class="text-sm font-semibold text-purple-800">
                        Taux de validation des candidats
                    </p>

                    <p class="mt-2 text-3xl font-bold text-purple-700">
                        {{ number_format(
                            $enrichment['validation_rate'] ?? 0,
                            2,
                            ',',
                            ' '
                        ) }} %
                    </p>

                </div>


                <div class="rounded-xl border border-yellow-200
                            bg-yellow-50 p-5">

                    <p class="text-sm font-semibold text-yellow-800">
                        Taux de doublons d’enrichissement
                    </p>

                    <p class="mt-2 text-3xl font-bold text-yellow-700">
                        {{ number_format(
                            $enrichment['duplicate_rate'] ?? 0,
                            2,
                            ',',
                            ' '
                        ) }} %
                    </p>

                </div>

            </div>


            @if(($recentBatches ?? collect())->isNotEmpty())

                <div class="mt-8 divide-y divide-gray-100
                            overflow-hidden rounded-xl border border-gray-200">

                    @foreach($recentBatches as $batch)

                        <div class="flex flex-col gap-3 px-5 py-4
                                    md:flex-row md:items-center
                                    md:justify-between">

                            <div>

                                <p class="font-semibold text-gray-900">
                                    {{ $batch->name }}
                                </p>

                                <p class="mt-1 text-sm text-gray-500">
                                    {{ $batch->source?->name ?? 'Source non renseignée' }}
                                    · {{ strtoupper($batch->import_type ?? '—') }}
                                </p>

                            </div>


                            <div class="flex flex-wrap gap-3 text-xs">

                                <span class="rounded-full bg-green-100
                                             px-3 py-1 font-semibold text-green-700">
                                    {{ number_format(
                                        $batch->accepted_rows ?? 0,
                                        0,
                                        ',',
                                        ' '
                                    ) }}
                                    acceptée(s)
                                </span>

                                <span class="rounded-full bg-yellow-100
                                             px-3 py-1 font-semibold text-yellow-700">
                                    {{ number_format(
                                        $batch->duplicate_rows ?? 0,
                                        0,
                                        ',',
                                        ' '
                                    ) }}
                                    doublon(s)
                                </span>

                                <span class="rounded-full bg-red-100
                                             px-3 py-1 font-semibold text-red-700">
                                    {{ number_format(
                                        $batch->rejected_rows ?? 0,
                                        0,
                                        ',',
                                        ' '
                                    ) }}
                                    rejetée(s)
                                </span>

                            </div>

                        </div>

                    @endforeach

                </div>

            @endif

        </section>


        {{-- =========================================================
             PRIORITÉS DE RENFORCEMENT
        ========================================================== --}}
        <section class="mt-8 rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

            <h2 class="text-lg font-bold text-gray-900">
                Priorités de renforcement
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Diagnostic automatique destiné à orienter les futures
                collectes de données.
            </p>


            <div class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-3">

                <div class="rounded-xl border border-yellow-200
                            bg-yellow-50 p-5">

                    <p class="text-sm font-semibold text-yellow-800">
                        Phrases très courtes
                    </p>

                    <p class="mt-2 text-3xl font-bold text-yellow-700">
                        {{ number_format(
                            $shortRate,
                            1,
                            ',',
                            ' '
                        ) }} %
                    </p>

                    <p class="mt-2 text-sm text-yellow-700">
                        Entrées contenant uniquement 1 à 4 mots.
                    </p>

                </div>


                <div class="rounded-xl border border-green-200
                            bg-green-50 p-5">

                    <p class="text-sm font-semibold text-green-800">
                        Longueur recommandée
                    </p>

                    <p class="mt-2 text-3xl font-bold text-green-700">
                        {{ number_format(
                            $recommendedRate,
                            1,
                            ',',
                            ' '
                        ) }} %
                    </p>

                    <p class="mt-2 text-sm text-green-700">
                        Entrées comportant entre 8 et 25 mots.
                    </p>

                </div>


                <div class="rounded-xl border border-red-200
                            bg-red-50 p-5">

                    <p class="text-sm font-semibold text-red-800">
                        Domaine non classé
                    </p>

                    <p class="mt-2 text-3xl font-bold text-red-700">
                        {{ number_format(
                            $unclassifiedRate,
                            1,
                            ',',
                            ' '
                        ) }} %
                    </p>

                    <p class="mt-2 text-sm text-red-700">
                        {{ number_format(
                            $unclassifiedCount,
                            0,
                            ',',
                            ' '
                        ) }}
                        paire(s) restent à classifier.
                    </p>

                </div>

            </div>


            <div class="mt-8 overflow-hidden rounded-xl
                        border border-gray-200">

                <div class="border-b border-gray-200
                            bg-gray-50 px-5 py-4">

                    <h3 class="font-bold text-gray-900">
                        Domaines sous-représentés
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Domaines représentant moins de 5 % du corpus.
                    </p>

                </div>


                <div class="overflow-x-auto">

                    <table class="min-w-full divide-y divide-gray-200">

                        <thead class="bg-gray-50">

                            <tr>

                                <th class="px-5 py-3 text-left
                                           text-xs font-semibold uppercase
                                           text-gray-500">
                                    Domaine
                                </th>

                                <th class="px-5 py-3 text-right
                                           text-xs font-semibold uppercase
                                           text-gray-500">
                                    Nombre
                                </th>

                                <th class="px-5 py-3 text-right
                                           text-xs font-semibold uppercase
                                           text-gray-500">
                                    Part
                                </th>

                                <th class="px-5 py-3 text-left
                                           text-xs font-semibold uppercase
                                           text-gray-500">
                                    Priorité
                                </th>

                            </tr>

                        </thead>


                        <tbody class="divide-y divide-gray-100">

                            @forelse($domainPriorities as $domain)

                                <tr>

                                    <td class="px-5 py-3 text-sm
                                               font-medium text-gray-700">

                                        {{ ucfirst(
                                            str_replace(
                                                '_',
                                                ' ',
                                                $domain['domain']
                                            )
                                        ) }}

                                    </td>


                                    <td class="px-5 py-3 text-right
                                               text-sm font-semibold
                                               text-gray-900">

                                        {{ number_format(
                                            $domain['total'],
                                            0,
                                            ',',
                                            ' '
                                        ) }}

                                    </td>


                                    <td class="px-5 py-3 text-right
                                               text-sm text-gray-600">

                                        {{ number_format(
                                            $domain['percentage'],
                                            1,
                                            ',',
                                            ' '
                                        ) }} %

                                    </td>


                                    <td class="px-5 py-3">

                                        @if($domain['percentage'] < 1)

                                            <span class="rounded-full bg-red-100
                                                         px-3 py-1 text-xs
                                                         font-semibold text-red-700">
                                                Très élevée
                                            </span>

                                        @elseif($domain['percentage'] < 3)

                                            <span class="rounded-full bg-orange-100
                                                         px-3 py-1 text-xs
                                                         font-semibold text-orange-700">
                                                Élevée
                                            </span>

                                        @else

                                            <span class="rounded-full bg-yellow-100
                                                         px-3 py-1 text-xs
                                                         font-semibold text-yellow-700">
                                                Moyenne
                                            </span>

                                        @endif

                                    </td>

                                </tr>

                            @empty

                                <tr>

                                    <td
                                        colspan="4"
                                        class="px-6 py-10 text-center
                                               text-gray-500"
                                    >
                                        Aucun domaine sous-représenté.
                                    </td>

                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>

        </section>


        {{-- =========================================================
             GRAPHIQUES
        ========================================================== --}}
        <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-2">

            <section class="rounded-2xl border border-gray-200
                            bg-white p-6 shadow-sm">

                <h2 class="text-lg font-bold text-gray-900">
                    Distribution des longueurs
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Répartition des phrases sources par nombre de mots.
                </p>

                <div class="mt-6 h-80">
                    <canvas id="lengthChart"></canvas>
                </div>

            </section>


            <section class="rounded-2xl border border-gray-200
                            bg-white p-6 shadow-sm">

                <h2 class="text-lg font-bold text-gray-900">
                    État du corpus principal
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Entrées validées, en attente et rejetées.
                </p>

                <div class="mx-auto mt-6 h-80 max-w-xl">
                    <canvas id="statusChart"></canvas>
                </div>

            </section>

        </div>


        <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2">

            <section class="rounded-2xl border border-gray-200
                            bg-white p-6 shadow-sm">

                <h2 class="text-lg font-bold text-gray-900">
                    État des candidats d’enrichissement
                </h2>

                <div class="mt-6 h-80">
                    <canvas id="enrichmentStatusChart"></canvas>
                </div>

            </section>


            <section class="rounded-2xl border border-gray-200
                            bg-white p-6 shadow-sm">

                <h2 class="text-lg font-bold text-gray-900">
                    Corpus initial et enrichissement
                </h2>

                <div class="mt-6 h-80">
                    <canvas id="enrichmentChart"></canvas>
                </div>

            </section>

        </div>


        <section class="mt-6 rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

            <h2 class="text-lg font-bold text-gray-900">
                Répartition du corpus par domaine
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Distribution thématique des paires du corpus.
            </p>

            <div class="mt-6 h-[520px]">
                <canvas id="domainChart"></canvas>
            </div>

        </section>


        {{-- =========================================================
             TABLEAU DOMAINES
        ========================================================== --}}
        <section class="mt-6 overflow-hidden rounded-2xl
                        border border-gray-200 bg-white shadow-sm">

            <div class="border-b border-gray-200 px-6 py-5">

                <h2 class="text-lg font-bold text-gray-900">
                    Détail par domaine
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Nombre et proportion de paires pour chaque domaine.
                </p>

            </div>


            <div class="overflow-x-auto">

                <table class="min-w-full divide-y divide-gray-200">

                    <thead class="bg-gray-50">

                        <tr>

                            <th class="px-5 py-4 text-left
                                       text-xs font-semibold uppercase
                                       text-gray-500">
                                Domaine
                            </th>

                            <th class="px-5 py-4 text-right
                                       text-xs font-semibold uppercase
                                       text-gray-500">
                                Nombre
                            </th>

                            <th class="px-5 py-4 text-right
                                       text-xs font-semibold uppercase
                                       text-gray-500">
                                Pourcentage
                            </th>

                        </tr>

                    </thead>


                    <tbody class="divide-y divide-gray-100">

                        @forelse($byDomain as $item)

                            @php
                                $percentage =
                                    $general['total'] > 0
                                        ? (
                                            $item->total
                                            / $general['total']
                                        ) * 100
                                        : 0;

                                $domainLabel = ucfirst(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $item->domain
                                            ?? 'non_classe'
                                    )
                                );
                            @endphp


                            <tr class="hover:bg-gray-50">

                                <td class="px-5 py-4 text-sm
                                           font-medium text-gray-700">
                                    {{ $domainLabel }}
                                </td>

                                <td class="px-5 py-4 text-right
                                           text-sm font-semibold
                                           text-gray-900">
                                    {{ number_format(
                                        $item->total,
                                        0,
                                        ',',
                                        ' '
                                    ) }}
                                </td>

                                <td class="px-5 py-4 text-right
                                           text-sm text-gray-600">
                                    {{ number_format(
                                        $percentage,
                                        1,
                                        ',',
                                        ' '
                                    ) }} %
                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="3"
                                    class="px-6 py-12 text-center
                                           text-gray-500"
                                >
                                    Aucune donnée disponible.
                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </section>


        {{-- =========================================================
             PRÉPARATION SCIENTIFIQUE / ML
        ========================================================== --}}
        <section class="mt-6 rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

            <h2 class="text-lg font-bold text-gray-900">
                Préparation scientifique et Machine Learning
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                État des ressources expérimentales de KÉLOU.
            </p>


            <div class="mt-6 grid grid-cols-2 gap-5
                        md:grid-cols-4 lg:grid-cols-8">

                @foreach([
                    'Versions dataset' =>
                        $ml['dataset_versions'],

                    'Prétraitements' =>
                        $ml['preprocessing_runs'],

                    'Entrées prétraitées' =>
                        $ml['preprocessed_entries'],

                    'Imports corpus' =>
                        $ml['imports'],

                    'Modèles' =>
                        $ml['translation_models'],

                    'Modèles terminés' =>
                        $ml['completed_models'],

                    'Campagnes' =>
                        $ml['campaigns'],

                    'Traductions' =>
                        $ml['translations'],
                ] as $label => $value)

                    <div class="rounded-xl bg-gray-50 p-4">

                        <p class="text-xs text-gray-500">
                            {{ $label }}
                        </p>

                        <p class="mt-2 text-xl font-bold text-gray-900">
                            {{ number_format(
                                $value,
                                0,
                                ',',
                                ' '
                            ) }}
                        </p>

                    </div>

                @endforeach

            </div>

        </section>


        {{-- =========================================================
             CAMPAGNES RÉCENTES
        ========================================================== --}}
        <section class="mt-6 overflow-hidden rounded-2xl
                        border border-gray-200 bg-white shadow-sm">

            <div class="flex items-center justify-between
                        border-b border-gray-200 px-6 py-5">

                <div>

                    <h2 class="text-lg font-bold text-gray-900">
                        Campagnes expérimentales récentes
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Historique des comparaisons scientifiques KÉLOU.
                    </p>

                </div>


                <a
                    href="{{ route('campaigns.index') }}"
                    class="text-sm font-semibold text-blue-600
                           hover:text-blue-800"
                >
                    Toutes les campagnes →
                </a>

            </div>


            <div class="divide-y divide-gray-100">

                @forelse($recentCampaigns as $campaign)

                    <div class="flex flex-col gap-3 px-6 py-5
                                md:flex-row
                                md:items-center md:justify-between">

                        <div>

                            <p class="font-semibold text-gray-900">
                                {{ $campaign->name }}
                            </p>

                            <p class="mt-1 text-sm text-gray-500">

                                Dataset #{{ $campaign->dataset_version_id }}
                                · {{ $campaign->epochs }} epoch(s)
                                · batch {{ $campaign->batch_size }}

                            </p>

                        </div>


                        <div class="flex items-center gap-3">

                            <span
                                class="rounded-full px-3 py-1
                                       text-xs font-semibold
                                       {{
                                           $campaign->status === 'completed'
                                               ? 'bg-green-100 text-green-700'
                                               : (
                                                   $campaign->status === 'failed'
                                                       ? 'bg-red-100 text-red-700'
                                                       : (
                                                           $campaign->status === 'running'
                                                               ? 'bg-blue-100 text-blue-700'
                                                               : 'bg-gray-100 text-gray-600'
                                                       )
                                               )
                                       }}"
                            >
                                {{ ucfirst($campaign->status) }}
                            </span>


                            <a
                                href="{{ route(
                                    'campaigns.report',
                                    $campaign
                                ) }}"
                                class="text-sm font-semibold
                                       text-blue-600 hover:text-blue-800"
                            >
                                Rapport
                            </a>

                        </div>

                    </div>

                @empty

                    <div class="px-6 py-10 text-center text-gray-500">
                        Aucune campagne disponible.
                    </div>

                @endforelse

            </div>

        </section>

    </div>


    {{-- =========================================================
         CHART.JS
    ========================================================== --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        document.addEventListener(
            'DOMContentLoaded',
            function () {

                const createChart = (
                    id,
                    config
                ) => {

                    const canvas =
                        document.getElementById(
                            id
                        );

                    if (! canvas) {
                        return;
                    }

                    new Chart(
                        canvas,
                        config
                    );
                };


                /*
                |--------------------------------------------------------------------------
                | Longueurs
                |--------------------------------------------------------------------------
                */

                createChart(
                    'lengthChart',
                    {
                        type: 'bar',

                        data: {
                            labels: [
                                '1–4 mots',
                                '5–7 mots',
                                '8–15 mots',
                                '16–25 mots',
                                '26–40 mots',
                                '> 40 mots'
                            ],

                            datasets: [{
                                label:
                                    'Nombre de phrases',

                                data: [
                                    {{ (int) $lengths['1_4'] }},
                                    {{ (int) $lengths['5_7'] }},
                                    {{ (int) $lengths['8_15'] }},
                                    {{ (int) $lengths['16_25'] }},
                                    {{ (int) $lengths['26_40'] }},
                                    {{ (int) $lengths['over_40'] }}
                                ],

                                borderWidth: 1
                            }]
                        },

                        options: {
                            responsive: true,
                            maintainAspectRatio: false,

                            plugins: {
                                legend: {
                                    display: false
                                }
                            },

                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        precision: 0
                                    }
                                }
                            }
                        }
                    }
                );


                /*
                |--------------------------------------------------------------------------
                | Statut corpus
                |--------------------------------------------------------------------------
                */

                createChart(
                    'statusChart',
                    {
                        type: 'doughnut',

                        data: {
                            labels: [
                                'Validées',
                                'En attente',
                                'Rejetées'
                            ],

                            datasets: [{
                                data: [
                                    {{ (int) $general['validated'] }},
                                    {{ (int) $general['pending'] }},
                                    {{ (int) $general['rejected'] }}
                                ],

                                borderWidth: 1
                            }]
                        },

                        options: {
                            responsive: true,
                            maintainAspectRatio: false,

                            plugins: {
                                legend: {
                                    position:
                                        'bottom'
                                }
                            }
                        }
                    }
                );


                /*
                |--------------------------------------------------------------------------
                | Enrichissement
                |--------------------------------------------------------------------------
                */

                createChart(
                    'enrichmentStatusChart',
                    {
                        type: 'bar',

                        data: {
                            labels: [
                                'Validés',
                                'En attente',
                                'Rejetés',
                                'Doublons'
                            ],

                            datasets: [{
                                label:
                                    'Candidats',

                                data: [
                                    {{ (int) ($enrichment['validated'] ?? 0) }},
                                    {{ (int) ($enrichment['pending'] ?? 0) }},
                                    {{ (int) ($enrichment['rejected'] ?? 0) }},
                                    {{ (int) ($enrichment['duplicates'] ?? 0) }}
                                ],

                                borderWidth: 1
                            }]
                        },

                        options: {
                            responsive: true,
                            maintainAspectRatio: false,

                            plugins: {
                                legend: {
                                    display: false
                                }
                            },

                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        precision: 0
                                    }
                                }
                            }
                        }
                    }
                );


                /*
                |--------------------------------------------------------------------------
                | Initial / enrichi
                |--------------------------------------------------------------------------
                */

                const totalCorpus =
                    {{ (int) $general['total'] }};

                const enrichedCorpus =
                    {{ (int) $general['enriched'] }};

                const initialCorpus =
                    Math.max(
                        0,
                        totalCorpus
                        - enrichedCorpus
                    );


                createChart(
                    'enrichmentChart',
                    {
                        type: 'bar',

                        data: {
                            labels: [
                                'Corpus initial',
                                'Corpus enrichi'
                            ],

                            datasets: [{
                                label:
                                    'Nombre de paires',

                                data: [
                                    initialCorpus,
                                    enrichedCorpus
                                ],

                                borderWidth: 1
                            }]
                        },

                        options: {
                            responsive: true,
                            maintainAspectRatio: false,

                            plugins: {
                                legend: {
                                    display: false
                                }
                            },

                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        precision: 0
                                    }
                                }
                            }
                        }
                    }
                );


                /*
                |--------------------------------------------------------------------------
                | Domaines
                |--------------------------------------------------------------------------
                */

                const domainLabels = {!! json_encode(
                    $byDomain
                        ->map(
                            function ($item) {

                                return ucfirst(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $item->domain
                                            ?? 'non_classe'
                                    )
                                );
                            }
                        )
                        ->values()
                        ->all(),
                    JSON_UNESCAPED_UNICODE
                ) !!};


                const domainValues = {!! json_encode(
                    $byDomain
                        ->pluck('total')
                        ->map(
                            fn ($value) =>
                                (int) $value
                        )
                        ->values()
                        ->all()
                ) !!};


                createChart(
                    'domainChart',
                    {
                        type: 'bar',

                        data: {
                            labels:
                                domainLabels,

                            datasets: [{
                                label:
                                    'Nombre de paires',

                                data:
                                    domainValues,

                                borderWidth: 1
                            }]
                        },

                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            indexAxis: 'y',

                            plugins: {
                                legend: {
                                    display: false
                                }
                            },

                            scales: {
                                x: {
                                    beginAtZero: true,
                                    ticks: {
                                        precision: 0
                                    }
                                }
                            }
                        }
                    }
                );
            }
        );
    </script>

</x-app-layout>