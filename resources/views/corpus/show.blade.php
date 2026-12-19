<x-app-layout>

    <div class="mx-auto max-w-6xl">

        {{-- Messages --}}
        @if(session('success'))
            <div class="mb-6 rounded-xl border border-green-200
                        bg-green-50 p-4 text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-xl border border-red-200
                        bg-red-50 p-4">
                <ul class="list-disc pl-5 text-sm text-red-600">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif


        {{-- En-tête --}}
        <div class="mb-8 flex flex-col gap-4
                    md:flex-row md:items-center md:justify-between">

            <div>
                <h1 class="text-3xl font-bold text-gray-900">
                    Détail de la paire
                </h1>

                <p class="mt-2 text-gray-500">
                    Consultation, correction et validation scientifique.
                </p>
            </div>

            <div class="flex flex-wrap gap-3">

                <a
                    href="{{ route('corpus.index') }}"
                    class="rounded-xl border border-gray-300
                           bg-white px-5 py-3 text-sm
                           font-semibold text-gray-700
                           hover:bg-gray-50"
                >
                    ← Retour au corpus
                </a>

                <a
                    href="{{ route('corpus.edit', $entry) }}"
                    class="rounded-xl bg-blue-600
                           px-5 py-3 text-sm font-semibold
                           text-white hover:bg-blue-700"
                >
                    Modifier
                </a>

            </div>

        </div>


        {{-- Phrases --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

            <div class="rounded-2xl border border-gray-200
                        bg-white p-7 shadow-sm">

                <div class="flex items-center justify-between">

                    <p class="text-sm font-semibold uppercase
                              tracking-wide text-gray-400">
                        Arabe tchadien romanisé
                    </p>

                    <span class="rounded-full bg-blue-50
                                 px-3 py-1 text-xs
                                 font-semibold text-blue-700">
                        Source
                    </span>

                </div>

                <p class="mt-5 text-xl leading-9 text-gray-900">
                    {{ $entry->ar_td_latin }}
                </p>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-7 shadow-sm">

                <div class="flex items-center justify-between">

                    <p class="text-sm font-semibold uppercase
                              tracking-wide text-gray-400">
                        Français
                    </p>

                    <span class="rounded-full bg-green-50
                                 px-3 py-1 text-xs
                                 font-semibold text-green-700">
                        Cible
                    </span>

                </div>

                <p class="mt-5 text-xl leading-9 text-gray-900">
                    {{ $entry->fr }}
                </p>

            </div>

        </div>


        {{-- Métadonnées --}}
        <div class="mt-6 rounded-2xl border border-gray-200
                    bg-white p-6 shadow-sm">

            <h2 class="text-lg font-bold text-gray-900">
                Métadonnées
            </h2>

            <div class="mt-6 grid grid-cols-2 gap-6
                        md:grid-cols-3 xl:grid-cols-6">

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


                <div>
                    <p class="text-xs uppercase text-gray-400">
                        Statut
                    </p>

                    <div class="mt-1">

                        @if($entry->status === 'validated')

                            <span class="rounded-full bg-green-100
                                         px-3 py-1 text-xs
                                         font-semibold text-green-700">
                                Validée
                            </span>

                        @elseif($entry->status === 'rejected')

                            <span class="rounded-full bg-red-100
                                         px-3 py-1 text-xs
                                         font-semibold text-red-700">
                                Rejetée
                            </span>

                        @else

                            <span class="rounded-full bg-yellow-100
                                         px-3 py-1 text-xs
                                         font-semibold text-yellow-700">
                                En attente
                            </span>

                        @endif

                    </div>
                </div>


                <div>
                    <p class="text-xs uppercase text-gray-400">
                        Source
                    </p>

                    <p class="mt-1 truncate font-semibold text-gray-800">
                        {{ $entry->source ?? '—' }}
                    </p>
                </div>

            </div>


            {{-- Problèmes détectés --}}
            @if(!empty($entry->issues))

                <div class="mt-6 rounded-xl border border-red-100
                            bg-red-50 p-4">

                    <p class="text-sm font-semibold text-red-700">
                        Problèmes détectés
                    </p>

                    @if(is_array($entry->issues))

                        <ul class="mt-2 list-disc space-y-1
                                   pl-5 text-sm text-red-600">

                            @foreach($entry->issues as $issue)

                                @if(is_scalar($issue))
                                    <li>{{ $issue }}</li>
                                @else
                                    <li>
                                        {{ json_encode(
                                            $issue,
                                            JSON_UNESCAPED_UNICODE
                                        ) }}
                                    </li>
                                @endif

                            @endforeach

                        </ul>

                    @else

                        <p class="mt-2 text-sm text-red-600">
                            {{ $entry->issues }}
                        </p>

                    @endif

                </div>

            @endif


            {{-- Suggestions --}}
            @if(!empty($entry->suggestions))

                <div class="mt-4 rounded-xl border border-blue-100
                            bg-blue-50 p-4">

                    <p class="text-sm font-semibold text-blue-700">
                        Suggestions
                    </p>

                    @if(is_array($entry->suggestions))

                        <ul class="mt-2 list-disc space-y-1
                                   pl-5 text-sm text-blue-600">

                            @foreach($entry->suggestions as $suggestion)

                                @if(is_scalar($suggestion))
                                    <li>{{ $suggestion }}</li>
                                @else
                                    <li>
                                        {{ json_encode(
                                            $suggestion,
                                            JSON_UNESCAPED_UNICODE
                                        ) }}
                                    </li>
                                @endif

                            @endforeach

                        </ul>

                    @else

                        <p class="mt-2 text-sm text-blue-600">
                            {{ $entry->suggestions }}
                        </p>

                    @endif

                </div>

            @endif

        </div>


        {{-- Validation scientifique --}}
        <div class="mt-8">

            <div class="mb-5">
                <h2 class="text-2xl font-bold text-gray-900">
                    Validation scientifique
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Décidez du statut de cette paire et conservez
                    une trace de la décision.
                </p>
            </div>


            <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">

                {{-- Valider --}}
                <form
                    method="POST"
                    action="{{ route('corpus.validate', $entry) }}"
                    class="rounded-2xl border border-green-200
                           bg-green-50 p-6"
                >
                    @csrf

                    <div class="mb-4">
                        <p class="font-bold text-green-800">
                            Valider
                        </p>

                        <p class="mt-1 text-sm text-green-700">
                            La paire est correcte et exploitable.
                        </p>
                    </div>

                    <label
                        for="validate_comment"
                        class="text-sm font-semibold text-green-800"
                    >
                        Commentaire facultatif
                    </label>

                    <textarea
                        id="validate_comment"
                        name="comment"
                        rows="4"
                        class="mt-2 w-full rounded-xl
                               border-green-200 bg-white
                               focus:border-green-500
                               focus:ring-green-500"
                        placeholder="Observation éventuelle..."
                    ></textarea>

                    <button
                        type="submit"
                        class="mt-5 w-full rounded-xl
                               bg-green-600 px-5 py-3
                               text-sm font-semibold text-white
                               hover:bg-green-700"
                    >
                        Valider la paire
                    </button>
                </form>


                {{-- Rejeter --}}
                <form
                    method="POST"
                    action="{{ route('corpus.reject', $entry) }}"
                    class="rounded-2xl border border-red-200
                           bg-red-50 p-6"
                >
                    @csrf

                    <div class="mb-4">
                        <p class="font-bold text-red-800">
                            Rejeter
                        </p>

                        <p class="mt-1 text-sm text-red-700">
                            La paire présente une anomalie importante.
                        </p>
                    </div>

                    <label
                        for="reject_comment"
                        class="text-sm font-semibold text-red-800"
                    >
                        Motif du rejet
                    </label>

                    <textarea
                        id="reject_comment"
                        name="comment"
                        rows="4"
                        required
                        class="mt-2 w-full rounded-xl
                               border-red-200 bg-white
                               focus:border-red-500
                               focus:ring-red-500"
                        placeholder="Expliquez pourquoi cette paire est rejetée..."
                    ></textarea>

                    <button
                        type="submit"
                        class="mt-5 w-full rounded-xl
                               bg-red-600 px-5 py-3
                               text-sm font-semibold text-white
                               hover:bg-red-700"
                    >
                        Rejeter la paire
                    </button>
                </form>


                {{-- En attente --}}
                <form
                    method="POST"
                    action="{{ route('corpus.pending', $entry) }}"
                    class="rounded-2xl border border-yellow-200
                           bg-yellow-50 p-6"
                >
                    @csrf

                    <div class="mb-4">
                        <p class="font-bold text-yellow-800">
                            Remettre en attente
                        </p>

                        <p class="mt-1 text-sm text-yellow-700">
                            La paire nécessite un examen complémentaire.
                        </p>
                    </div>

                    <label
                        for="pending_comment"
                        class="text-sm font-semibold text-yellow-800"
                    >
                        Commentaire
                    </label>

                    <textarea
                        id="pending_comment"
                        name="comment"
                        rows="4"
                        class="mt-2 w-full rounded-xl
                               border-yellow-200 bg-white
                               focus:border-yellow-500
                               focus:ring-yellow-500"
                        placeholder="Pourquoi remettre cette paire en attente ?"
                    ></textarea>

                    <button
                        type="submit"
                        class="mt-5 w-full rounded-xl
                               bg-yellow-500 px-5 py-3
                               text-sm font-semibold text-white
                               hover:bg-yellow-600"
                    >
                        Remettre en attente
                    </button>
                </form>

            </div>

        </div>


        {{-- Historique --}}
        <div class="mt-8 overflow-hidden rounded-2xl
                    border border-gray-200 bg-white shadow-sm">

            <div class="border-b border-gray-200 px-6 py-5">

                <h2 class="text-lg font-bold text-gray-900">
                    Historique de validation
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Traçabilité des décisions prises sur cette paire.
                </p>

            </div>


            <div class="divide-y divide-gray-100">

                @forelse(
                    $entry->validations->sortByDesc('created_at')
                    as $validation
                )

                    <div class="px-6 py-5">

                        <div class="flex flex-col gap-3
                                    sm:flex-row sm:items-center
                                    sm:justify-between">

                            <div>

                                @if($validation->decision === 'validated')

                                    <span class="rounded-full bg-green-100
                                                 px-3 py-1 text-xs
                                                 font-semibold text-green-700">
                                        Validée
                                    </span>

                                @elseif($validation->decision === 'rejected')

                                    <span class="rounded-full bg-red-100
                                                 px-3 py-1 text-xs
                                                 font-semibold text-red-700">
                                        Rejetée
                                    </span>

                                @else

                                    <span class="rounded-full bg-yellow-100
                                                 px-3 py-1 text-xs
                                                 font-semibold text-yellow-700">
                                        En attente
                                    </span>

                                @endif

                                <p class="mt-3 text-sm text-gray-600">
                                    Par
                                    <strong>
                                        {{ $validation->user?->name
                                            ?? 'Utilisateur supprimé' }}
                                    </strong>
                                </p>

                            </div>


                            <p class="text-sm text-gray-400">
                                {{ $validation->created_at?->format(
                                    'd/m/Y H:i'
                                ) }}
                            </p>

                        </div>


                        @if($validation->comment)

                            <div class="mt-4 rounded-xl bg-gray-50 p-4">

                                <p class="text-sm text-gray-700">
                                    {{ $validation->comment }}
                                </p>

                            </div>

                        @endif

                    </div>

                @empty

                    <div class="px-6 py-12 text-center">

                        <p class="text-gray-500">
                            Aucune décision enregistrée pour cette paire.
                        </p>

                    </div>

                @endforelse

            </div>

        </div>

    </div>

</x-app-layout>