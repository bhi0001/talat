<x-app-layout>

    <div class="mx-auto max-w-7xl">

        {{-- En-tête --}}
        <div class="mb-8 flex flex-col gap-4
                    lg:flex-row lg:items-center lg:justify-between">

            <div>
                <h1 class="text-3xl font-bold text-gray-900">
                    Sources du renforcement
                </h1>

                <p class="mt-2 text-gray-500">
                    Enregistrez et documentez les sources utilisées
                    pour enrichir le corpus KÉLOU.
                </p>
            </div>

            <a
                href="{{ route('enrichment.index') }}"
                class="rounded-xl border border-gray-300
                       bg-white px-5 py-3 text-sm
                       font-semibold text-gray-700
                       hover:bg-gray-50"
            >
                ← Tableau de renforcement
            </a>

        </div>


        {{-- Messages --}}
        @if(session('success'))

            <div class="mb-6 rounded-xl
                        border border-green-200
                        bg-green-50 p-4 text-green-700">

                {{ session('success') }}

            </div>

        @endif


        @if($errors->any())

            <div class="mb-6 rounded-xl
                        border border-red-200
                        bg-red-50 p-4">

                <p class="font-semibold text-red-700">
                    Certaines informations doivent être corrigées.
                </p>

                <ul class="mt-2 list-disc pl-5 text-sm text-red-600">

                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach

                </ul>

            </div>

        @endif


        <div class="grid grid-cols-1 gap-8 xl:grid-cols-5">

            {{-- Formulaire --}}
            <div class="xl:col-span-2">

                <form
                    method="POST"
                    action="{{ route('enrichment.sources.store') }}"
                    class="rounded-2xl border border-gray-200
                           bg-white p-7 shadow-sm"
                >

                    @csrf

                    <div>
                        <h2 class="text-xl font-bold text-gray-900">
                            Ajouter une source
                        </h2>

                        <p class="mt-1 text-sm text-gray-500">
                            Les données de provenance seront conservées
                            avec les futurs candidats d’enrichissement.
                        </p>
                    </div>


                    {{-- Nom --}}
                    <div class="mt-6">

                        <label
                            for="name"
                            class="text-sm font-semibold text-gray-700"
                        >
                            Nom de la source *
                        </label>

                        <input
                            id="name"
                            type="text"
                            name="name"
                            required
                            value="{{ old('name') }}"
                            placeholder="Ex. ADT19"
                            class="mt-2 w-full rounded-xl border-gray-300
                                   focus:border-blue-500 focus:ring-blue-500"
                        >

                    </div>


                    {{-- Type --}}
                    <div class="mt-5">

                        <label
                            for="source_type"
                            class="text-sm font-semibold text-gray-700"
                        >
                            Type de source *
                        </label>

                        <select
                            id="source_type"
                            name="source_type"
                            required
                            class="mt-2 w-full rounded-xl border-gray-300
                                   focus:border-blue-500 focus:ring-blue-500"
                        >

                            @foreach([
                                'external_text' => 'Texte externe',
                                'religious_text' => 'Texte religieux',
                                'manual_collection' => 'Collecte manuelle',
                                'oral_transcription' => 'Transcription orale',
                                'parallel_corpus' => 'Corpus parallèle',
                                'academic_source' => 'Source académique',
                                'other' => 'Autre',
                            ] as $value => $label)

                                <option
                                    value="{{ $value }}"
                                    @selected(
                                        old('source_type', 'external_text')
                                        === $value
                                    )
                                >
                                    {{ $label }}
                                </option>

                            @endforeach

                        </select>

                    </div>


                    {{-- Langue --}}
                    <div class="mt-5">

                        <label
                            for="language"
                            class="text-sm font-semibold text-gray-700"
                        >
                            Langue *
                        </label>

                        <select
                            id="language"
                            name="language"
                            required
                            class="mt-2 w-full rounded-xl border-gray-300"
                        >

                            <option
                                value="ar_td_latin"
                                @selected(
                                    old('language', 'ar_td_latin')
                                    === 'ar_td_latin'
                                )
                            >
                                Arabe tchadien romanisé
                            </option>

                            <option
                                value="fr"
                                @selected(old('language') === 'fr')
                            >
                                Français
                            </option>

                            <option
                                value="parallel"
                                @selected(old('language') === 'parallel')
                            >
                                Bilingue / parallèle
                            </option>

                        </select>

                    </div>


                    {{-- Domaine --}}
                    <div class="mt-5">

                        <label
                            for="domain"
                            class="text-sm font-semibold text-gray-700"
                        >
                            Domaine
                        </label>

                        <select
                            id="domain"
                            name="domain"
                            class="mt-2 w-full rounded-xl border-gray-300"
                        >

                            <option value="">
                                Non défini
                            </option>

                            @foreach([
                                'daily_life' => 'Vie quotidienne',
                                'education' => 'Éducation',
                                'health' => 'Santé',
                                'agriculture' => 'Agriculture',
                                'commerce' => 'Commerce',
                                'administration' => 'Administration',
                                'transport' => 'Transport',
                                'family' => 'Famille',
                                'culture' => 'Culture',
                                'religion' => 'Religion',
                                'security' => 'Sécurité',
                                'technology' => 'Technologie',
                                'conversation' => 'Conversation',
                                'other' => 'Autre',
                            ] as $value => $label)

                                <option
                                    value="{{ $value }}"
                                    @selected(old('domain') === $value)
                                >
                                    {{ $label }}
                                </option>

                            @endforeach

                        </select>

                    </div>


                    {{-- Éditeur --}}
                    <div class="mt-5">

                        <label
                            for="publisher"
                            class="text-sm font-semibold text-gray-700"
                        >
                            Éditeur / organisme
                        </label>

                        <input
                            id="publisher"
                            type="text"
                            name="publisher"
                            value="{{ old('publisher') }}"
                            placeholder="Organisation responsable de la source"
                            class="mt-2 w-full rounded-xl border-gray-300"
                        >

                    </div>


                    {{-- Auteur --}}
                    <div class="mt-5">

                        <label
                            for="author"
                            class="text-sm font-semibold text-gray-700"
                        >
                            Auteur
                        </label>

                        <input
                            id="author"
                            type="text"
                            name="author"
                            value="{{ old('author') }}"
                            placeholder="Auteur ou équipe, si connu"
                            class="mt-2 w-full rounded-xl border-gray-300"
                        >

                    </div>


                    {{-- URL --}}
                    <div class="mt-5">

                        <label
                            for="source_url"
                            class="text-sm font-semibold text-gray-700"
                        >
                            URL de la source
                        </label>

                        <input
                            id="source_url"
                            type="url"
                            name="source_url"
                            value="{{ old('source_url') }}"
                            placeholder="https://..."
                            class="mt-2 w-full rounded-xl border-gray-300"
                        >

                    </div>


                    {{-- Licence --}}
                    <div class="mt-5">

                        <label
                            for="license_name"
                            class="text-sm font-semibold text-gray-700"
                        >
                            Licence / droits d’utilisation
                        </label>

                        <input
                            id="license_name"
                            type="text"
                            name="license_name"
                            value="{{ old('license_name') }}"
                            placeholder="Ex. À vérifier"
                            class="mt-2 w-full rounded-xl border-gray-300"
                        >

                    </div>


                    {{-- URL licence --}}
                    <div class="mt-5">

                        <label
                            for="license_url"
                            class="text-sm font-semibold text-gray-700"
                        >
                            URL des conditions d’utilisation
                        </label>

                        <input
                            id="license_url"
                            type="url"
                            name="license_url"
                            value="{{ old('license_url') }}"
                            placeholder="https://..."
                            class="mt-2 w-full rounded-xl border-gray-300"
                        >

                    </div>


                    {{-- Notes licence --}}
                    <div class="mt-5">

                        <label
                            for="license_notes"
                            class="text-sm font-semibold text-gray-700"
                        >
                            Notes sur la licence
                        </label>

                        <textarea
                            id="license_notes"
                            name="license_notes"
                            rows="3"
                            class="mt-2 w-full rounded-xl border-gray-300"
                            placeholder="Restrictions, vérifications à effectuer..."
                        >{{ old('license_notes') }}</textarea>

                    </div>


                    {{-- Redistribution --}}
                    <div class="mt-5 rounded-xl border border-yellow-200
                                bg-yellow-50 p-4">

                        <label class="flex items-start gap-3">

                            <input
                                type="checkbox"
                                name="redistribution_allowed"
                                value="1"
                                class="mt-1 rounded border-gray-300"
                                @checked(old('redistribution_allowed'))
                            >

                            <span>
                                <span class="block text-sm font-semibold
                                             text-yellow-800">
                                    Redistribution autorisée
                                </span>

                                <span class="mt-1 block text-xs
                                             leading-5 text-yellow-700">
                                    À cocher uniquement lorsque les droits
                                    de redistribution du contenu ont été
                                    clairement vérifiés.
                                </span>
                            </span>

                        </label>

                    </div>


                    {{-- Description --}}
                    <div class="mt-5">

                        <label
                            for="description"
                            class="text-sm font-semibold text-gray-700"
                        >
                            Description
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                            class="mt-2 w-full rounded-xl border-gray-300"
                            placeholder="Nature et intérêt scientifique de cette source..."
                        >{{ old('description') }}</textarea>

                    </div>


                    <button
                        type="submit"
                        class="mt-7 w-full rounded-xl
                               bg-blue-600 px-6 py-3
                               text-sm font-semibold text-white
                               hover:bg-blue-700"
                    >
                        Enregistrer la source
                    </button>

                </form>

            </div>


            {{-- Liste des sources --}}
            <div class="xl:col-span-3">

                <div class="overflow-hidden rounded-2xl
                            border border-gray-200
                            bg-white shadow-sm">

                    <div class="border-b border-gray-200 px-6 py-5">

                        <div class="flex items-center justify-between">

                            <div>
                                <h2 class="text-lg font-bold text-gray-900">
                                    Sources enregistrées
                                </h2>

                                <p class="mt-1 text-sm text-gray-500">
                                    Provenance des données candidates
                                    au renforcement.
                                </p>
                            </div>

                            <span class="rounded-full bg-gray-100
                                         px-3 py-1 text-xs
                                         font-semibold text-gray-600">
                                {{ $sources->total() }} source(s)
                            </span>

                        </div>

                    </div>


                    <div class="divide-y divide-gray-100">

                        @forelse($sources as $source)

                            <div class="px-6 py-5">

                                <div class="flex flex-col gap-4
                                            lg:flex-row
                                            lg:items-start
                                            lg:justify-between">

                                    <div class="min-w-0">

                                        <div class="flex flex-wrap
                                                    items-center gap-2">

                                            <h3 class="font-bold text-gray-900">
                                                {{ $source->name }}
                                            </h3>

                                            @if($source->status === 'active')

                                                <span class="rounded-full
                                                             bg-green-100
                                                             px-2.5 py-1
                                                             text-xs font-semibold
                                                             text-green-700">
                                                    Active
                                                </span>

                                            @else

                                                <span class="rounded-full
                                                             bg-gray-100
                                                             px-2.5 py-1
                                                             text-xs font-semibold
                                                             text-gray-600">
                                                    {{ ucfirst($source->status) }}
                                                </span>

                                            @endif

                                        </div>


                                        <p class="mt-2 text-sm text-gray-600">
                                            {{ $source->publisher
                                                ?? 'Éditeur non renseigné' }}
                                        </p>


                                        <div class="mt-3 flex flex-wrap gap-2">

                                            <span class="rounded-full
                                                         bg-blue-50
                                                         px-3 py-1
                                                         text-xs font-medium
                                                         text-blue-700">
                                                {{ str_replace(
                                                    '_',
                                                    ' ',
                                                    $source->source_type
                                                ) }}
                                            </span>

                                            @if($source->domain)

                                                <span class="rounded-full
                                                             bg-purple-50
                                                             px-3 py-1
                                                             text-xs font-medium
                                                             text-purple-700">

                                                    {{ ucfirst(
                                                        str_replace(
                                                            '_',
                                                            ' ',
                                                            $source->domain
                                                        )
                                                    ) }}

                                                </span>

                                            @endif


                                            @if($source->redistribution_allowed)

                                                <span class="rounded-full
                                                             bg-green-50
                                                             px-3 py-1
                                                             text-xs font-medium
                                                             text-green-700">
                                                    Redistribution autorisée
                                                </span>

                                            @else

                                                <span class="rounded-full
                                                             bg-yellow-50
                                                             px-3 py-1
                                                             text-xs font-medium
                                                             text-yellow-700">
                                                    Droits à vérifier
                                                </span>

                                            @endif

                                        </div>


                                        @if($source->description)

                                            <p class="mt-3 text-sm
                                                      leading-6 text-gray-500">
                                                {{ $source->description }}
                                            </p>

                                        @endif

                                    </div>


                                    <div class="shrink-0 text-right">

                                        <p class="text-2xl font-bold
                                                  text-gray-900">
                                            {{ $source->batches_count }}
                                        </p>

                                        <p class="text-xs text-gray-400">
                                            lot(s)
                                        </p>

                                        @if($source->source_url)

                                            <a
                                                href="{{ $source->source_url }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="mt-3 inline-block
                                                       text-sm font-semibold
                                                       text-blue-600
                                                       hover:text-blue-800"
                                            >
                                                Consulter ↗
                                            </a>

                                        @endif

                                    </div>

                                </div>

                            </div>

                        @empty

                            <div class="px-6 py-16 text-center">

                                <p class="text-gray-500">
                                    Aucune source n’est encore enregistrée.
                                </p>

                            </div>

                        @endforelse

                    </div>


                    @if($sources->hasPages())

                        <div class="border-t border-gray-200
                                    px-6 py-4">

                            {{ $sources->links() }}

                        </div>

                    @endif

                </div>

            </div>

        </div>

    </div>

</x-app-layout>