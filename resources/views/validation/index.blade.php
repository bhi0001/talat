<x-app-layout>

    <div class="mx-auto max-w-6xl">

        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">
                Validation scientifique
            </h1>

            <p class="mt-2 text-gray-500">
                Validation et contrôle qualité des paires du corpus
                arabe tchadien romanisé–français.
            </p>
        </div>


        {{-- Statistiques --}}
        <div class="mb-8 grid grid-cols-1 gap-5 sm:grid-cols-3">

            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">
                    En attente
                </p>

                <p class="mt-2 text-2xl font-bold text-yellow-600">
                    {{ number_format($totalPending, 0, ',', ' ') }}
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">
                    Validées
                </p>

                <p class="mt-2 text-2xl font-bold text-green-600">
                    {{ number_format($totalValidated, 0, ',', ' ') }}
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">
                    Rejetées
                </p>

                <p class="mt-2 text-2xl font-bold text-red-600">
                    {{ number_format($totalRejected, 0, ',', ' ') }}
                </p>
            </div>

        </div>


        {{-- Message succès --}}
        @if(session('success'))

            <div class="mb-6 rounded-xl border border-green-200
                        bg-green-50 p-4 text-green-700">
                {{ session('success') }}
            </div>

        @endif


        @if($entry)

            {{-- Progression --}}
            <div class="mb-6 rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <div class="flex items-center justify-between">

                    <div>
                        <p class="text-sm font-semibold text-gray-700">
                            Progression de la validation
                        </p>

                        <p class="mt-1 text-sm text-gray-500">
                            Paire actuellement examinée :
                            {{ $position }}
                        </p>
                    </div>

                    <div class="text-right">

                        <p class="text-sm text-gray-500">
                            Restantes
                        </p>

                        <p class="text-xl font-bold text-yellow-600">
                            {{ $totalPending }}
                        </p>

                    </div>

                </div>

            </div>


            {{-- Paire --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

                <div class="rounded-2xl border border-gray-200
                            bg-white p-7 shadow-sm">

                    <p class="text-sm font-semibold uppercase
                              tracking-wide text-gray-400">
                        Arabe tchadien romanisé
                    </p>

                    <p class="mt-5 text-xl leading-9 text-gray-900">
                        {{ $entry->ar_td_latin }}
                    </p>

                </div>


                <div class="rounded-2xl border border-gray-200
                            bg-white p-7 shadow-sm">

                    <p class="text-sm font-semibold uppercase
                              tracking-wide text-gray-400">
                        Français
                    </p>

                    <p class="mt-5 text-xl leading-9 text-gray-900">
                        {{ $entry->fr }}
                    </p>

                </div>

            </div>


            {{-- Métadonnées --}}
            <div class="mt-6 rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

                <div class="grid grid-cols-2 gap-6 md:grid-cols-4">

                    <div>
                        <p class="text-xs uppercase text-gray-400">
                            ID
                        </p>

                        <p class="mt-1 font-semibold text-gray-800">
                            {{ $entry->external_id ?? $entry->id }}
                        </p>
                    </div>


                    <div>
                        <p class="text-xs uppercase text-gray-400">
                            Domaine
                        </p>

                        <p class="mt-1 font-semibold text-gray-800">
                            {{ $entry->domain ?? '—' }}
                        </p>
                    </div>


                    <div>
                        <p class="text-xs uppercase text-gray-400">
                            Registre
                        </p>

                        <p class="mt-1 font-semibold text-gray-800">
                            {{ $entry->register ?? '—' }}
                        </p>
                    </div>


                    <div>
                        <p class="text-xs uppercase text-gray-400">
                            Qualité
                        </p>

                        <p class="mt-1 font-semibold text-gray-800">
                            {{ $entry->quality_score ?? '—' }}
                        </p>
                    </div>

                </div>


                {{-- Problèmes --}}
                @if(!empty($entry->issues))

                    <div class="mt-6 rounded-xl bg-red-50 p-4">

                        <p class="text-sm font-semibold text-red-700">
                            Problèmes détectés
                        </p>

                        <div class="mt-2 space-y-1 text-sm text-red-600">

                            @foreach((array) $entry->issues as $issue)

                                <p>
                                    @if(is_array($issue))
                                        {{ $issue['message']
                                            ?? json_encode(
                                                $issue,
                                                JSON_UNESCAPED_UNICODE
                                            )
                                        }}
                                    @else
                                        {{ $issue }}
                                    @endif
                                </p>

                            @endforeach

                        </div>

                    </div>

                @endif


                {{-- Suggestions --}}
                @if(!empty($entry->suggestions))

                    <div class="mt-4 rounded-xl bg-blue-50 p-4">

                        <p class="text-sm font-semibold text-blue-700">
                            Suggestions
                        </p>

                        <div class="mt-2 space-y-1 text-sm text-blue-600">

                            @foreach((array) $entry->suggestions as $suggestion)

                                <p>
                                    @if(is_array($suggestion))
                                        {{ $suggestion['message']
                                            ?? json_encode(
                                                $suggestion,
                                                JSON_UNESCAPED_UNICODE
                                            )
                                        }}
                                    @else
                                        {{ $suggestion }}
                                    @endif
                                </p>

                            @endforeach

                        </div>

                    </div>

                @endif

            </div>


            {{-- Actions --}}
            <div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-3">

                {{-- Validation --}}
                <form
                    method="POST"
                    action="{{ route('corpus.validate', $entry) }}"
                    class="rounded-2xl border border-green-200
                           bg-green-50 p-5"
                >
                    @csrf

                    <label class="text-sm font-semibold text-green-800">
                        Commentaire facultatif
                    </label>

                    <textarea
                        name="comment"
                        rows="3"
                        class="mt-3 w-full rounded-xl border-green-200"
                        placeholder="Observation..."
                    ></textarea>

                    <button
                        type="submit"
                        class="mt-4 w-full rounded-xl bg-green-600
                               px-5 py-3 font-semibold text-white
                               hover:bg-green-700"
                    >
                        Valider
                    </button>

                </form>


                {{-- Rejet --}}
                <form
                    method="POST"
                    action="{{ route('corpus.reject', $entry) }}"
                    class="rounded-2xl border border-red-200
                           bg-red-50 p-5"
                >
                    @csrf

                    <label class="text-sm font-semibold text-red-800">
                        Motif du rejet
                    </label>

                    <textarea
                        name="comment"
                        rows="3"
                        required
                        class="mt-3 w-full rounded-xl border-red-200"
                        placeholder="Motif obligatoire..."
                    ></textarea>

                    <button
                        type="submit"
                        class="mt-4 w-full rounded-xl bg-red-600
                               px-5 py-3 font-semibold text-white
                               hover:bg-red-700"
                    >
                        Rejeter
                    </button>

                </form>


                {{-- Correction --}}
                <div class="rounded-2xl border border-blue-200
                            bg-blue-50 p-5">

                    <p class="text-sm font-semibold text-blue-800">
                        Correction linguistique
                    </p>

                    <p class="mt-3 text-sm text-blue-700">
                        Modifiez la transcription, la traduction,
                        le domaine ou le score avant validation.
                    </p>

                    <a
                        href="{{ route('corpus.edit', $entry) }}"
                        class="mt-6 block rounded-xl bg-blue-600
                               px-5 py-3 text-center font-semibold
                               text-white hover:bg-blue-700"
                    >
                        Corriger la paire
                    </a>

                </div>

            </div>


            {{-- Navigation --}}
            <div class="mt-8 flex items-center justify-between">

                <div>

                    @if($previousEntry)

                        <a
                            href="{{ route('validation.index', [
                                'entry' => $previousEntry->id
                            ]) }}"
                            class="rounded-xl border border-gray-300
                                   bg-white px-5 py-3 text-sm
                                   font-semibold text-gray-700
                                   hover:bg-gray-50"
                        >
                            ← Précédent
                        </a>

                    @endif

                </div>


                <a
                    href="{{ route('corpus.show', $entry) }}"
                    class="text-sm font-semibold text-blue-600
                           hover:text-blue-800"
                >
                    Voir la fiche complète
                </a>


                <div>

                    @if($nextEntry)

                        <a
                            href="{{ route('validation.index', [
                                'entry' => $nextEntry->id
                            ]) }}"
                            class="rounded-xl border border-gray-300
                                   bg-white px-5 py-3 text-sm
                                   font-semibold text-gray-700
                                   hover:bg-gray-50"
                        >
                            Suivant →
                        </a>

                    @endif

                </div>

            </div>


        @else

            <div class="rounded-2xl border border-green-200
                        bg-green-50 p-10 text-center">

                <p class="text-3xl">
                    ✓
                </p>

                <h2 class="mt-4 text-xl font-bold text-green-800">
                    Validation terminée
                </h2>

                <p class="mt-2 text-green-700">
                    Aucune paire n'est actuellement en attente.
                </p>

            </div>

        @endif

    </div>

</x-app-layout>