<x-app-layout>

    <div class="mx-auto max-w-5xl">

        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">
                Modifier une paire
            </h1>

            <p class="mt-2 text-gray-500">
                Corrigez la transcription, la traduction
                et les métadonnées de cette paire.
            </p>
        </div>


        @if($errors->any())

            <div class="mb-6 rounded-xl border border-red-200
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


        <form
            method="POST"
            action="{{ route('corpus.update', $entry) }}"
            class="rounded-2xl border border-gray-200
                   bg-white p-8 shadow-sm"
        >

            @csrf
            @method('PATCH')


            {{-- Arabe tchadien romanisé --}}
            <div>

                <label
                    for="ar_td_latin"
                    class="text-sm font-semibold text-gray-700"
                >
                    Arabe tchadien romanisé
                </label>

                <textarea
                    id="ar_td_latin"
                    name="ar_td_latin"
                    rows="5"
                    required
                    class="mt-2 w-full rounded-xl border-gray-300
                           focus:border-blue-500
                           focus:ring-blue-500"
                >{{ old('ar_td_latin', $entry->ar_td_latin) }}</textarea>

                <p class="mt-2 text-xs text-gray-500">
                    Utilisez uniquement la transcription en alphabet latin
                    retenue pour le corpus KÉLOU.
                </p>

            </div>


            {{-- Français --}}
            <div class="mt-6">

                <label
                    for="fr"
                    class="text-sm font-semibold text-gray-700"
                >
                    Traduction française
                </label>

                <textarea
                    id="fr"
                    name="fr"
                    rows="5"
                    required
                    class="mt-2 w-full rounded-xl border-gray-300
                           focus:border-blue-500
                           focus:ring-blue-500"
                >{{ old('fr', $entry->fr) }}</textarea>

            </div>


            {{-- Métadonnées --}}
            <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-3">


                {{-- Domaine --}}
                <div>

                    <label
                        for="domain"
                        class="text-sm font-semibold text-gray-700"
                    >
                        Domaine
                    </label>

                    <input
                        id="domain"
                        type="text"
                        name="domain"
                        value="{{ old('domain', $entry->domain) }}"
                        required
                        class="mt-2 w-full rounded-xl border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                    >

                </div>


                {{-- Registre --}}
                <div>

                    <label
                        for="register"
                        class="text-sm font-semibold text-gray-700"
                    >
                        Registre
                    </label>

                    <select
                        id="register"
                        name="register"
                        required
                        class="mt-2 w-full rounded-xl border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                    >

                        @foreach([
                            'general' => 'Général',
                            'ndjamena_spoken' => 'Parlé à N’Djaména',
                            'regional_spoken' => 'Parlé régional',
                            'formal' => 'Formel',
                            'technical' => 'Technique',
                            'religious' => 'Religieux'
                        ] as $value => $label)

                            <option
                                value="{{ $value }}"
                                @selected(
                                    old('register', $entry->register) === $value
                                )
                            >
                                {{ $label }}
                            </option>

                        @endforeach

                    </select>

                </div>


                {{-- Qualité --}}
                <div>

                    <label
                        for="quality_score"
                        class="text-sm font-semibold text-gray-700"
                    >
                        Score qualité
                    </label>

                    <input
                        id="quality_score"
                        type="number"
                        name="quality_score"
                        min="0"
                        max="100"
                        step="0.01"
                        value="{{ old(
                            'quality_score',
                            $entry->quality_score
                        ) }}"
                        class="mt-2 w-full rounded-xl border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                    >

                </div>

            </div>


            {{-- Problèmes détectés --}}
            <div class="mt-6">

                <label
                    for="issues"
                    class="text-sm font-semibold text-gray-700"
                >
                    Problèmes détectés
                </label>

                <textarea
                    id="issues"
                    name="issues"
                    rows="5"
                    class="mt-2 w-full rounded-xl border-gray-300
                           font-mono text-sm
                           focus:border-blue-500
                           focus:ring-blue-500"
                >{{ old(
                    'issues',
                    is_array($entry->issues)
                        ? json_encode(
                            $entry->issues,
                            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                        )
                        : ($entry->issues ?? '')
                ) }}</textarea>

                <p class="mt-2 text-xs text-gray-500">
                    Ce champ est stocké au format JSON.
                </p>

            </div>


            {{-- Suggestions --}}
            <div class="mt-6">

                <label
                    for="suggestions"
                    class="text-sm font-semibold text-gray-700"
                >
                    Suggestions
                </label>

                <textarea
                    id="suggestions"
                    name="suggestions"
                    rows="5"
                    class="mt-2 w-full rounded-xl border-gray-300
                           font-mono text-sm
                           focus:border-blue-500
                           focus:ring-blue-500"
                >{{ old(
                    'suggestions',
                    is_array($entry->suggestions)
                        ? json_encode(
                            $entry->suggestions,
                            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                        )
                        : ($entry->suggestions ?? '')
                ) }}</textarea>

                <p class="mt-2 text-xs text-gray-500">
                    Ce champ est stocké au format JSON.
                </p>

            </div>


            {{-- Informations système --}}
            <div class="mt-8 rounded-xl bg-gray-50 p-5">

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Identifiant
                        </p>

                        <p class="mt-1 font-semibold text-gray-700">
                            {{ $entry->external_id ?? $entry->id }}
                        </p>

                    </div>


                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Statut actuel
                        </p>

                        <p class="mt-1 font-semibold text-gray-700">
                            {{ $entry->status }}
                        </p>

                    </div>


                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Source
                        </p>

                        <p class="mt-1 font-semibold text-gray-700">
                            {{ $entry->source ?? '—' }}
                        </p>

                    </div>

                </div>

            </div>


            {{-- Actions --}}
            <div class="mt-8 flex flex-col-reverse gap-3
                        sm:flex-row sm:justify-end">

                <a
                    href="{{ route('validation.index', [
                        'entry' => $entry->id
                    ]) }}"
                    class="rounded-xl border border-gray-300
                           px-5 py-3 text-center text-sm
                           font-semibold text-gray-700
                           hover:bg-gray-50"
                >
                    Annuler
                </a>

                <button
                    type="submit"
                    class="rounded-xl bg-blue-600
                           px-6 py-3 text-sm font-semibold
                           text-white hover:bg-blue-700"
                >
                    Enregistrer les modifications
                </button>

            </div>

        </form>

    </div>

</x-app-layout>