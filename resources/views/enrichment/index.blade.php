<x-app-layout>

    <div class="mx-auto max-w-7xl">

        {{-- =========================================================
             EN-TÊTE
        ========================================================== --}}
        <div class="mb-8">

            <h1 class="text-3xl font-bold text-gray-900">
                Renforcement du corpus
            </h1>

            <p class="mt-2 text-gray-500">
                Gestion des sources, des imports et des nouvelles
                paires candidates à l'enrichissement du corpus KÉLOU.
            </p>

        </div>


        {{-- =========================================================
             STATISTIQUES
        ========================================================== --}}
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">

            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Sources
                </p>

                <p class="mt-2 text-2xl font-bold text-gray-900">
                    {{ number_format(
                        $stats['sources'],
                        0,
                        ',',
                        ' '
                    ) }}
                </p>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Lots
                </p>

                <p class="mt-2 text-2xl font-bold text-blue-600">
                    {{ number_format(
                        $stats['batches'],
                        0,
                        ',',
                        ' '
                    ) }}
                </p>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Candidats
                </p>

                <p class="mt-2 text-2xl font-bold text-gray-900">
                    {{ number_format(
                        $stats['candidates'],
                        0,
                        ',',
                        ' '
                    ) }}
                </p>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    En attente
                </p>

                <p class="mt-2 text-2xl font-bold text-yellow-600">
                    {{ number_format(
                        $stats['pending'],
                        0,
                        ',',
                        ' '
                    ) }}
                </p>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Validés
                </p>

                <p class="mt-2 text-2xl font-bold text-green-600">
                    {{ number_format(
                        $stats['validated'],
                        0,
                        ',',
                        ' '
                    ) }}
                </p>

            </div>

        </div>


        {{-- =========================================================
             MODES DE RENFORCEMENT
        ========================================================== --}}
        <div class="mt-8">

            <div class="mb-4">

                <h2 class="text-xl font-bold text-gray-900">
                    Modes d’alimentation du corpus
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Choisissez la méthode utilisée pour ajouter
                    de nouvelles données à KÉLOU.
                </p>

            </div>


            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-4">

                {{-- Sources --}}
                <a
                    href="{{ route('enrichment.sources') }}"
                    class="rounded-2xl border border-gray-200
                           bg-white p-6 shadow-sm
                           transition
                           hover:border-blue-300
                           hover:shadow-md"
                >

                    <div class="flex items-center justify-between">

                        <div class="flex h-11 w-11 items-center
                                    justify-center rounded-xl
                                    bg-gray-100 text-xl">
                            📚
                        </div>

                        <span class="text-gray-300">
                            →
                        </span>

                    </div>

                    <h3 class="mt-5 font-bold text-gray-900">
                        Sources
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-gray-500">
                        Enregistrer et documenter les sources utilisées
                        pour enrichir KÉLOU.
                    </p>

                </a>


                {{-- Import manuel --}}
                <a
                    href="{{ route('enrichment.import') }}"
                    class="rounded-2xl border border-gray-200
                           bg-white p-6 shadow-sm
                           transition
                           hover:border-blue-300
                           hover:shadow-md"
                >

                    <div class="flex items-center justify-between">

                        <div class="flex h-11 w-11 items-center
                                    justify-center rounded-xl
                                    bg-blue-50 text-xl">
                            ✍️
                        </div>

                        <span class="text-gray-300">
                            →
                        </span>

                    </div>

                    <h3 class="mt-5 font-bold text-gray-900">
                        Saisie manuelle
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-gray-500">
                        Ajouter une paire arabe tchadien–français
                        directement depuis un formulaire.
                    </p>

                </a>


                {{-- Import CSV --}}
                <a
                    href="{{ route('enrichment.import.csv') }}"
                    class="rounded-2xl border border-gray-200
                           bg-white p-6 shadow-sm
                           transition
                           hover:border-green-300
                           hover:shadow-md"
                >

                    <div class="flex items-center justify-between">

                        <div class="flex h-11 w-11 items-center
                                    justify-center rounded-xl
                                    bg-green-50 text-xl">
                            📄
                        </div>

                        <span class="text-gray-300">
                            →
                        </span>

                    </div>

                    <h3 class="mt-5 font-bold text-gray-900">
                        Import CSV
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-gray-500">
                        Importer plusieurs nouvelles paires
                        dans un seul lot.
                    </p>

                </a>


                {{-- Collecte vocale --}}
                <a
                    href="{{ route('enrichment.voice') }}"
                    class="rounded-2xl border border-purple-200
                           bg-purple-50 p-6 shadow-sm
                           transition
                           hover:border-purple-400
                           hover:shadow-md"
                >

                    <div class="flex items-center justify-between">

                        <div class="flex h-11 w-11 items-center
                                    justify-center rounded-xl
                                    bg-white text-xl">
                            🎙️
                        </div>

                        <span class="text-purple-300">
                            →
                        </span>

                    </div>

                    <h3 class="mt-5 font-bold text-purple-900">
                        Collecte vocale
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-purple-700">
                        Dicter une phrase en arabe tchadien
                        et sa traduction française à l’aide du microphone.
                    </p>

                </a>

            </div>

        </div>


        {{-- =========================================================
             VALIDATION DES CANDIDATS
        ========================================================== --}}
        <div class="mt-8">

            <a
                href="{{ route('enrichment.candidates') }}"
                class="flex flex-col gap-4 rounded-2xl
                       border border-gray-200 bg-white
                       p-6 shadow-sm transition
                       hover:border-blue-300
                       hover:shadow-md
                       md:flex-row md:items-center
                       md:justify-between"
            >

                <div>

                    <h2 class="text-lg font-bold text-gray-900">
                        Candidats d’enrichissement
                    </h2>

                    <p class="mt-2 text-sm text-gray-500">
                        Examiner, modifier, valider ou rejeter les nouvelles
                        paires avant leur intégration au corpus principal.
                    </p>

                </div>


                <div class="flex items-center gap-4">

                    @if($stats['pending'] > 0)

                        <span class="rounded-full bg-yellow-100
                                     px-4 py-2 text-sm font-semibold
                                     text-yellow-700">

                            {{ number_format(
                                $stats['pending'],
                                0,
                                ',',
                                ' '
                            ) }}
                            en attente

                        </span>

                    @endif

                    <span class="font-semibold text-blue-600">
                        Examiner →
                    </span>

                </div>

            </a>

        </div>


        {{-- =========================================================
             SOURCES RÉCENTES / LOTS RÉCENTS
        ========================================================== --}}
        <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-2">

            {{-- Sources récentes --}}
            <div class="overflow-hidden rounded-2xl
                        border border-gray-200
                        bg-white shadow-sm">

                <div class="flex items-center justify-between
                            border-b border-gray-200
                            px-6 py-5">

                    <div>

                        <h2 class="text-lg font-bold text-gray-900">
                            Sources récentes
                        </h2>

                        <p class="mt-1 text-sm text-gray-500">
                            Dernières sources documentaires enregistrées.
                        </p>

                    </div>

                    <a
                        href="{{ route('enrichment.sources') }}"
                        class="text-sm font-semibold text-blue-600
                               hover:text-blue-800"
                    >
                        Voir tout
                    </a>

                </div>


                <div class="divide-y divide-gray-100">

                    @forelse($recentSources as $source)

                        <div class="px-6 py-4">

                            <div class="flex items-start
                                        justify-between gap-4">

                                <div>

                                    <p class="font-semibold text-gray-900">
                                        {{ $source->name }}
                                    </p>

                                    <p class="mt-1 text-sm text-gray-500">
                                        {{ $source->publisher
                                            ?? 'Éditeur non renseigné' }}
                                    </p>

                                </div>


                                @if($source->domain)

                                    <span class="rounded-full bg-gray-100
                                                 px-3 py-1 text-xs
                                                 font-semibold text-gray-600">

                                        {{ ucfirst(
                                            str_replace(
                                                '_',
                                                ' ',
                                                $source->domain
                                            )
                                        ) }}

                                    </span>

                                @endif

                            </div>

                        </div>

                    @empty

                        <div class="px-6 py-10 text-center text-gray-500">
                            Aucune source enregistrée.
                        </div>

                    @endforelse

                </div>

            </div>


            {{-- Lots récents --}}
            <div class="overflow-hidden rounded-2xl
                        border border-gray-200
                        bg-white shadow-sm">

                <div class="border-b border-gray-200 px-6 py-5">

                    <h2 class="text-lg font-bold text-gray-900">
                        Lots récents
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Dernières opérations de renforcement effectuées.
                    </p>

                </div>


                <div class="divide-y divide-gray-100">

                    @forelse($recentBatches as $batch)

                        <div class="px-6 py-4">

                            <div class="flex items-start
                                        justify-between gap-4">

                                <div>

                                    <p class="font-semibold text-gray-900">
                                        {{ $batch->name }}
                                    </p>

                                    <p class="mt-1 text-sm text-gray-500">
                                        Source :
                                        {{ $batch->source?->name ?? '—' }}
                                    </p>

                                </div>


                                <div class="text-right">

                                    @php
                                        $typeLabel = match(
                                            $batch->import_type
                                        ) {
                                            'manual' => 'Manuel',
                                            'csv' => 'CSV',
                                            'voice' => 'Vocal',
                                            default => ucfirst(
                                                $batch->import_type
                                                ?? 'Autre'
                                            ),
                                        };
                                    @endphp

                                    <span class="rounded-full bg-blue-50
                                                 px-3 py-1 text-xs
                                                 font-semibold text-blue-700">
                                        {{ $typeLabel }}
                                    </span>


                                    <p class="mt-2 text-xs text-gray-400">
                                        {{ $batch->created_at?->format(
                                            'd/m/Y H:i'
                                        ) }}
                                    </p>

                                </div>

                            </div>

                        </div>

                    @empty

                        <div class="px-6 py-10 text-center text-gray-500">
                            Aucun lot d'enrichissement.
                        </div>

                    @endforelse

                </div>

            </div>

        </div>


        {{-- =========================================================
             RAPPEL DU WORKFLOW
        ========================================================== --}}
        <div class="mt-8 rounded-2xl border border-blue-200
                    bg-blue-50 p-6">

            <h2 class="font-bold text-blue-900">
                Workflow scientifique du renforcement
            </h2>

            <div class="mt-4 grid grid-cols-1 gap-3
                        text-sm text-blue-800
                        md:grid-cols-5">

                <div class="rounded-xl bg-white/70 p-4 text-center">
                    Source
                </div>

                <div class="rounded-xl bg-white/70 p-4 text-center">
                    Acquisition
                </div>

                <div class="rounded-xl bg-white/70 p-4 text-center">
                    Contrôle qualité
                </div>

                <div class="rounded-xl bg-white/70 p-4 text-center">
                    Validation humaine
                </div>

                <div class="rounded-xl bg-white/70 p-4 text-center">
                    Corpus KÉLOU
                </div>

            </div>

        </div>

    </div>

</x-app-layout>