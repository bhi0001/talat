<x-app-layout>

    <div class="mx-auto max-w-7xl space-y-6">

        {{-- En-tête --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h2 class="text-2xl font-bold text-slate-900">
                    Alimentation du corpus KÉLOU
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Collecte, contrôle et validation des nouvelles données
                    linguistiques arabe tchadien romanisé–français.
                </p>
            </div>

            <a
                href="{{ route('corpus-submissions.create') }}"
                class="inline-flex items-center justify-center rounded-xl
                       bg-blue-700 px-5 py-3 text-sm font-semibold text-white
                       shadow-sm transition hover:bg-blue-800"
            >
                + Ajouter une donnée
            </a>

        </div>


        {{-- Messages --}}
        @if (session('success'))
            <div class="rounded-xl border border-green-200 bg-green-50
                        px-5 py-4 text-sm text-green-800">
                {{ session('success') }}
            </div>
        @endif

        @if (session('warning'))
            <div class="rounded-xl border border-amber-200 bg-amber-50
                        px-5 py-4 text-sm text-amber-800">
                {{ session('warning') }}
            </div>
        @endif


        {{-- Protection scientifique --}}
        <div class="rounded-2xl border border-blue-200 bg-blue-50 p-5">

            <div class="flex gap-3">

                <div class="flex h-10 w-10 shrink-0 items-center
                            justify-center rounded-xl bg-blue-700
                            font-bold text-white">
                    K
                </div>

                <div>
                    <h3 class="font-semibold text-blue-950">
                        Zone de collecte contrôlée
                    </h3>

                    <p class="mt-1 text-sm leading-6 text-blue-800">
                        Les données ajoutées ici ne sont pas injectées
                        directement dans le corpus officiel ni dans les
                        datasets d'entraînement. Elles passent d'abord par
                        les contrôles automatiques et la validation humaine.
                    </p>
                </div>

            </div>

        </div>


        {{-- Statistiques --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">

            <div class="rounded-2xl bg-white p-5 shadow-sm
                        ring-1 ring-slate-200">
                <p class="text-sm font-medium text-slate-500">
                    Total collecté
                </p>

                <p class="mt-2 text-3xl font-bold text-slate-900">
                    {{ number_format($stats['total']) }}
                </p>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm
                        ring-1 ring-slate-200">
                <p class="text-sm font-medium text-slate-500">
                    En attente
                </p>

                <p class="mt-2 text-3xl font-bold text-amber-600">
                    {{ number_format($stats['pending']) }}
                </p>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm
                        ring-1 ring-slate-200">
                <p class="text-sm font-medium text-slate-500">
                    Validées
                </p>

                <p class="mt-2 text-3xl font-bold text-green-600">
                    {{ number_format($stats['validated']) }}
                </p>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-sm
                        ring-1 ring-slate-200">
                <p class="text-sm font-medium text-slate-500">
                    Single words
                </p>

                <p class="mt-2 text-3xl font-bold text-blue-700">
                    {{ number_format($stats['single_words']) }}
                </p>
            </div>

        </div>


        {{-- Contrôles qualité --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">

            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-semibold uppercase tracking-wide
                          text-slate-500">
                    Brouillons
                </p>

                <p class="mt-1 text-xl font-bold text-slate-800">
                    {{ $stats['draft'] }}
                </p>
            </div>

            <div class="rounded-xl border border-red-200 bg-red-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide
                          text-red-600">
                    Doublons
                </p>

                <p class="mt-1 text-xl font-bold text-red-700">
                    {{ $stats['duplicates'] }}
                </p>
            </div>

            <div class="rounded-xl border border-orange-200 bg-orange-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide
                          text-orange-600">
                    Conflits
                </p>

                <p class="mt-1 text-xl font-bold text-orange-700">
                    {{ $stats['conflicts'] }}
                </p>
            </div>

            <div class="rounded-xl border border-purple-200
                        bg-purple-50 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide
                          text-purple-600">
                    Évaluation indépendante
                </p>

                <p class="mt-1 text-xl font-bold text-purple-700">
                    {{ $stats['independent_evaluation'] }}
                </p>
            </div>

        </div>


        {{-- Filtres --}}
        <div class="rounded-2xl bg-white p-5 shadow-sm
                    ring-1 ring-slate-200">

            <form
                method="GET"
                action="{{ route('corpus-submissions.index') }}"
                class="grid gap-4 lg:grid-cols-4"
            >

                <div class="lg:col-span-2">
                    <label
                        for="search"
                        class="mb-1 block text-sm font-medium text-slate-700"
                    >
                        Recherche
                    </label>

                    <input
                        id="search"
                        name="search"
                        type="text"
                        value="{{ request('search') }}"
                        placeholder="Source ou traduction française..."
                        class="w-full rounded-xl border-slate-300
                               shadow-sm focus:border-blue-500
                               focus:ring-blue-500"
                    >
                </div>

                <div>
                    <label
                        for="status"
                        class="mb-1 block text-sm font-medium text-slate-700"
                    >
                        Statut
                    </label>

                    <select
                        id="status"
                        name="status"
                        class="w-full rounded-xl border-slate-300
                               shadow-sm focus:border-blue-500
                               focus:ring-blue-500"
                    >
                        <option value="">Tous</option>
                        <option value="draft"
                            @selected(request('status') === 'draft')>
                            Brouillon
                        </option>
                        <option value="pending"
                            @selected(request('status') === 'pending')>
                            En attente
                        </option>
                        <option value="validated"
                            @selected(request('status') === 'validated')>
                            Validée
                        </option>
                        <option value="rejected"
                            @selected(request('status') === 'rejected')>
                            Rejetée
                        </option>
                        <option value="imported"
                            @selected(request('status') === 'imported')>
                            Importée
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="entry_type"
                        class="mb-1 block text-sm font-medium text-slate-700"
                    >
                        Type
                    </label>

                    <select
                        id="entry_type"
                        name="entry_type"
                        class="w-full rounded-xl border-slate-300
                               shadow-sm focus:border-blue-500
                               focus:ring-blue-500"
                    >
                        <option value="">Tous</option>

                        <option
                            value="single_word"
                            @selected(request('entry_type') === 'single_word')
                        >
                            Single word
                        </option>

                        <option
                            value="short_sentence"
                            @selected(request('entry_type') === 'short_sentence')
                        >
                            Phrase courte
                        </option>

                        <option
                            value="medium_sentence"
                            @selected(request('entry_type') === 'medium_sentence')
                        >
                            Phrase moyenne
                        </option>

                        <option
                            value="long_sentence"
                            @selected(request('entry_type') === 'long_sentence')
                        >
                            Phrase longue
                        </option>
                    </select>
                </div>

                <div class="flex gap-2 lg:col-span-4">

                    <button
                        type="submit"
                        class="rounded-xl bg-slate-800 px-5 py-2.5
                               text-sm font-semibold text-white
                               hover:bg-slate-900"
                    >
                        Filtrer
                    </button>

                    <a
                        href="{{ route('corpus-submissions.index') }}"
                        class="rounded-xl border border-slate-300
                               bg-white px-5 py-2.5 text-sm font-semibold
                               text-slate-700 hover:bg-slate-50"
                    >
                        Réinitialiser
                    </a>

                </div>

            </form>

        </div>


        {{-- Tableau --}}
        <div class="overflow-hidden rounded-2xl bg-white shadow-sm
                    ring-1 ring-slate-200">

            <div class="overflow-x-auto">

                <table class="min-w-full divide-y divide-slate-200">

                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs
                                       font-semibold uppercase tracking-wide
                                       text-slate-500">
                                Source
                            </th>

                            <th class="px-5 py-3 text-left text-xs
                                       font-semibold uppercase tracking-wide
                                       text-slate-500">
                                Français
                            </th>

                            <th class="px-5 py-3 text-left text-xs
                                       font-semibold uppercase tracking-wide
                                       text-slate-500">
                                Type
                            </th>

                            <th class="px-5 py-3 text-left text-xs
                                       font-semibold uppercase tracking-wide
                                       text-slate-500">
                                Contrôle
                            </th>

                            <th class="px-5 py-3 text-left text-xs
                                       font-semibold uppercase tracking-wide
                                       text-slate-500">
                                Statut
                            </th>

                            <th class="px-5 py-3 text-right text-xs
                                       font-semibold uppercase tracking-wide
                                       text-slate-500">
                                Action
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 bg-white">

                        @forelse ($submissions as $submission)

                            <tr class="hover:bg-slate-50">

                                <td class="px-5 py-4">
                                    <div class="font-semibold text-slate-900">
                                        {{ $submission->source }}
                                    </div>

                                    <div class="mt-1 text-xs text-slate-400">
                                        {{ $submission->source_word_count }}
                                        mot(s)
                                    </div>
                                </td>

                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $submission->target_fr }}
                                </td>

                                <td class="px-5 py-4">

                                    @if ($submission->entry_type === 'single_word')
                                        <span class="rounded-full bg-blue-100
                                                     px-2.5 py-1 text-xs
                                                     font-semibold text-blue-700">
                                            Single word
                                        </span>
                                    @elseif ($submission->entry_type === 'short_sentence')
                                        <span class="rounded-full bg-cyan-100
                                                     px-2.5 py-1 text-xs
                                                     font-semibold text-cyan-700">
                                            Phrase courte
                                        </span>
                                    @elseif ($submission->entry_type === 'medium_sentence')
                                        <span class="rounded-full bg-indigo-100
                                                     px-2.5 py-1 text-xs
                                                     font-semibold text-indigo-700">
                                            Phrase moyenne
                                        </span>
                                    @else
                                        <span class="rounded-full bg-slate-100
                                                     px-2.5 py-1 text-xs
                                                     font-semibold text-slate-700">
                                            Phrase longue
                                        </span>
                                    @endif

                                </td>

                                <td class="px-5 py-4 text-sm">

                                    <div class="flex flex-wrap gap-1">

                                        @if ($submission->duplicate_exact)
                                            <span class="rounded-full bg-red-100
                                                         px-2 py-1 text-xs
                                                         font-semibold text-red-700">
                                                Doublon
                                            </span>
                                        @endif

                                        @if ($submission->source_conflict)
                                            <span class="rounded-full
                                                         bg-orange-100
                                                         px-2 py-1 text-xs
                                                         font-semibold
                                                         text-orange-700">
                                                Conflit
                                            </span>
                                        @endif

                                        @if ($submission->is_independent_evaluation)
                                            <span class="rounded-full
                                                         bg-purple-100
                                                         px-2 py-1 text-xs
                                                         font-semibold
                                                         text-purple-700">
                                                Évaluation
                                            </span>
                                        @endif

                                        @if (
                                            !$submission->duplicate_exact
                                            && !$submission->source_conflict
                                            && !$submission->is_independent_evaluation
                                        )
                                            <span class="rounded-full
                                                         bg-green-100
                                                         px-2 py-1 text-xs
                                                         font-semibold
                                                         text-green-700">
                                                Conforme
                                            </span>
                                        @endif

                                    </div>

                                </td>

                                <td class="px-5 py-4">

                                    @switch($submission->status)

                                        @case('validated')
                                            <span class="rounded-full
                                                         bg-green-100
                                                         px-2.5 py-1 text-xs
                                                         font-semibold
                                                         text-green-700">
                                                Validée
                                            </span>
                                            @break

                                        @case('rejected')
                                            <span class="rounded-full
                                                         bg-red-100
                                                         px-2.5 py-1 text-xs
                                                         font-semibold
                                                         text-red-700">
                                                Rejetée
                                            </span>
                                            @break

                                        @case('imported')
                                            <span class="rounded-full
                                                         bg-blue-100
                                                         px-2.5 py-1 text-xs
                                                         font-semibold
                                                         text-blue-700">
                                                Importée
                                            </span>
                                            @break

                                        @default
                                            <span class="rounded-full
                                                         bg-amber-100
                                                         px-2.5 py-1 text-xs
                                                         font-semibold
                                                         text-amber-700">
                                                En attente
                                            </span>

                                    @endswitch

                                </td>

                                <td class="px-5 py-4 text-right">

                                    <a
                                        href="{{ route(
                                            'corpus-submissions.show',
                                            $submission
                                        ) }}"
                                        class="text-sm font-semibold
                                               text-blue-700 hover:text-blue-900"
                                    >
                                        Examiner
                                    </a>

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td
                                    colspan="6"
                                    class="px-6 py-14 text-center"
                                >
                                    <p class="font-semibold text-slate-700">
                                        Aucune donnée collectée.
                                    </p>

                                    <p class="mt-1 text-sm text-slate-500">
                                        Commencez par ajouter une donnée
                                        linguistique à KÉLOU.
                                    </p>
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>


            @if ($submissions->hasPages())
                <div class="border-t border-slate-200 px-5 py-4">
                    {{ $submissions->links() }}
                </div>
            @endif

        </div>

    </div>

</x-app-layout>