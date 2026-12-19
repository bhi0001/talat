<x-app-layout>

    <div>

        {{-- En-tête --}}
        <div class="mb-8 flex flex-col gap-4
                    lg:flex-row lg:items-center lg:justify-between">

            <div>
                <h1 class="text-3xl font-bold text-gray-900">
                    Corpus
                </h1>

                <p class="mt-2 text-gray-500">
                    Consultation et gestion du corpus parallèle
                    arabe tchadien romanisé–français.
                </p>
            </div>

            <div class="flex flex-wrap gap-3">

                <a
                    href="{{ route('corpus.import.create') }}"
                    class="rounded-xl bg-blue-600 px-5 py-3
                           text-sm font-semibold text-white
                           hover:bg-blue-700"
                >
                    Importer CSV
                </a>

                <a
                    href="{{ route('validation.index') }}"
                    class="rounded-xl border border-gray-300
                           bg-white px-5 py-3 text-sm
                           font-semibold text-gray-700
                           hover:bg-gray-50"
                >
                    Validation
                </a>

            </div>

        </div>


        {{-- Statistiques --}}
        <div class="mb-6 grid grid-cols-2 gap-4
                    md:grid-cols-4">

            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Total
                </p>

                <p class="mt-2 text-2xl font-bold text-gray-900">
                    {{ number_format($stats['total'], 0, ',', ' ') }}
                </p>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Validées
                </p>

                <p class="mt-2 text-2xl font-bold text-green-600">
                    {{ number_format($stats['validated'], 0, ',', ' ') }}
                </p>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    En attente
                </p>

                <p class="mt-2 text-2xl font-bold text-yellow-600">
                    {{ number_format($stats['pending'], 0, ',', ' ') }}
                </p>

            </div>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">

                <p class="text-sm text-gray-500">
                    Rejetées
                </p>

                <p class="mt-2 text-2xl font-bold text-red-600">
                    {{ number_format($stats['rejected'], 0, ',', ' ') }}
                </p>

            </div>

        </div>


        {{-- Filtres --}}
        <div class="mb-6 rounded-2xl border border-gray-200
                    bg-white p-6 shadow-sm">

            <form
                method="GET"
                action="{{ route('corpus.index') }}"
            >

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-4">

                    {{-- Recherche --}}
                    <div class="lg:col-span-2">

                        <label class="text-sm font-semibold text-gray-700">
                            Recherche
                        </label>

                        <input
                            type="text"
                            name="q"
                            value="{{ request('q') }}"
                            placeholder="Mot, traduction, domaine, ID..."
                            class="mt-2 w-full rounded-xl border-gray-300"
                        >

                    </div>


                    {{-- Statut --}}
                    <div>

                        <label class="text-sm font-semibold text-gray-700">
                            Statut
                        </label>

                        <select
                            name="status"
                            class="mt-2 w-full rounded-xl border-gray-300"
                        >

                            <option value="">
                                Tous
                            </option>

                            <option
                                value="validated"
                                @selected(request('status') === 'validated')
                            >
                                Validé
                            </option>

                            <option
                                value="pending"
                                @selected(request('status') === 'pending')
                            >
                                En attente
                            </option>

                            <option
                                value="rejected"
                                @selected(request('status') === 'rejected')
                            >
                                Rejeté
                            </option>

                        </select>

                    </div>


                    {{-- Domaine --}}
                    <div>

                        <label class="text-sm font-semibold text-gray-700">
                            Domaine
                        </label>

                        <select
                            name="domain"
                            class="mt-2 w-full rounded-xl border-gray-300"
                        >

                            <option value="">
                                Tous
                            </option>

                            @foreach($domains as $domain)

                                <option
                                    value="{{ $domain }}"
                                    @selected(request('domain') === $domain)
                                >
                                    {{ ucfirst(
                                        str_replace('_', ' ', $domain)
                                    ) }}
                                </option>

                            @endforeach

                        </select>

                    </div>


                    {{-- Registre --}}
                    <div>

                        <label class="text-sm font-semibold text-gray-700">
                            Registre
                        </label>

                        <select
                            name="register"
                            class="mt-2 w-full rounded-xl border-gray-300"
                        >

                            <option value="">
                                Tous
                            </option>

                            @foreach($registers as $register)

                                <option
                                    value="{{ $register }}"
                                    @selected(request('register') === $register)
                                >
                                    {{ ucfirst(
                                        str_replace('_', ' ', $register)
                                    ) }}
                                </option>

                            @endforeach

                        </select>

                    </div>


                    {{-- Qualité minimum --}}
                    <div>

                        <label class="text-sm font-semibold text-gray-700">
                            Qualité min.
                        </label>

                        <input
                            type="number"
                            name="quality_min"
                            min="0"
                            max="100"
                            value="{{ request('quality_min') }}"
                            class="mt-2 w-full rounded-xl border-gray-300"
                        >

                    </div>


                    {{-- Qualité maximum --}}
                    <div>

                        <label class="text-sm font-semibold text-gray-700">
                            Qualité max.
                        </label>

                        <input
                            type="number"
                            name="quality_max"
                            min="0"
                            max="100"
                            value="{{ request('quality_max') }}"
                            class="mt-2 w-full rounded-xl border-gray-300"
                        >

                    </div>


                    {{-- Nombre de lignes --}}
                    <div>

                        <label class="text-sm font-semibold text-gray-700">
                            Lignes par page
                        </label>

                        <select
                            name="per_page"
                            class="mt-2 w-full rounded-xl border-gray-300"
                        >

                            @foreach([25, 50, 100] as $size)

                                <option
                                    value="{{ $size }}"
                                    @selected(
                                        (int) request(
                                            'per_page',
                                            25
                                        ) === $size
                                    )
                                >
                                    {{ $size }}
                                </option>

                            @endforeach

                        </select>

                    </div>

                </div>


                <div class="mt-5 flex flex-wrap justify-end gap-3">

                    <a
                        href="{{ route('corpus.index') }}"
                        class="rounded-xl border border-gray-300
                               px-5 py-3 text-sm font-semibold
                               text-gray-700 hover:bg-gray-50"
                    >
                        Réinitialiser
                    </a>

                    <button
                        type="submit"
                        class="rounded-xl bg-gray-900
                               px-6 py-3 text-sm font-semibold
                               text-white hover:bg-gray-800"
                    >
                        Appliquer les filtres
                    </button>

                </div>

            </form>

        </div>


        {{-- Résultats --}}
        <div class="overflow-hidden rounded-2xl
                    border border-gray-200 bg-white shadow-sm">

            <div class="flex flex-col gap-3 border-b
                        border-gray-200 px-6 py-4
                        sm:flex-row sm:items-center
                        sm:justify-between">

                <p class="text-sm text-gray-500">
                    {{ number_format(
                        $entries->total(),
                        0,
                        ',',
                        ' '
                    ) }}
                    résultat(s)
                </p>

                <p class="text-sm text-gray-500">
                    Page {{ $entries->currentPage() }}
                    sur {{ $entries->lastPage() }}
                </p>

            </div>


            <div class="overflow-x-auto">

                <table class="min-w-full divide-y divide-gray-200">

                   <thead class="bg-gray-50">

    <tr>

        {{-- Sélection multiple --}}
        <th class="px-5 py-4">
            <input
                type="checkbox"
                id="selectAll"
                class="rounded border-gray-300 text-blue-600
                       focus:ring-blue-500"
            >
        </th>

        <th class="px-5 py-4 text-left
                   text-xs font-semibold
                   uppercase text-gray-500">
            ID
        </th>

        <th class="px-5 py-4 text-left
                   text-xs font-semibold
                   uppercase text-gray-500">
            Arabe tchadien romanisé
        </th>

        <th class="px-5 py-4 text-left
                   text-xs font-semibold
                   uppercase text-gray-500">
            Français
        </th>

        <th class="px-5 py-4 text-left
                   text-xs font-semibold
                   uppercase text-gray-500">
            Domaine
        </th>

        <th class="px-5 py-4 text-left
                   text-xs font-semibold
                   uppercase text-gray-500">
            Qualité
        </th>

        <th class="px-5 py-4 text-left
                   text-xs font-semibold
                   uppercase text-gray-500">
            Statut
        </th>

        <th class="px-5 py-4 text-left
                   text-xs font-semibold
                   uppercase text-gray-500">
            Actions
        </th>

    </tr>

</thead>


                    <tbody class="divide-y divide-gray-100">

    @forelse($entries as $entry)

        <tr class="hover:bg-gray-50">

            {{-- Sélection multiple --}}
            <td class="px-5 py-4">
                <input
                    type="checkbox"
                    name="entries[]"
                    value="{{ $entry->id }}"
                    class="entry-checkbox rounded border-gray-300
                           text-blue-600 focus:ring-blue-500"
                >
            </td>


            {{-- ID --}}
            <td class="whitespace-nowrap
                       px-5 py-4 text-sm
                       text-gray-500">
                {{ $entry->external_id ?? $entry->id }}
            </td>


            {{-- Arabe tchadien romanisé --}}
            <td class="max-w-sm px-5 py-4">

                <p class="line-clamp-2 text-sm
                          font-medium text-gray-900">
                    {{ $entry->ar_td_latin }}
                </p>

            </td>


            {{-- Français --}}
            <td class="max-w-sm px-5 py-4">

                <p class="line-clamp-2
                          text-sm text-gray-700">
                    {{ $entry->fr }}
                </p>

            </td>


            {{-- Domaine --}}
            <td class="whitespace-nowrap
                       px-5 py-4 text-sm
                       text-gray-600">

                {{ ucfirst(
                    str_replace(
                        '_',
                        ' ',
                        $entry->domain
                    )
                ) }}

            </td>


            {{-- Qualité --}}
            <td class="whitespace-nowrap px-5 py-4">

                @php
                    $score = $entry->quality_score;
                @endphp

                @if($score === null)

                    <span class="text-sm text-gray-400">
                        —
                    </span>

                @elseif($score >= 90)

                    <span class="font-semibold text-green-600">
                        {{ number_format($score, 0) }}
                    </span>

                @elseif($score >= 70)

                    <span class="font-semibold text-yellow-600">
                        {{ number_format($score, 0) }}
                    </span>

                @else

                    <span class="font-semibold text-red-600">
                        {{ number_format($score, 0) }}
                    </span>

                @endif

            </td>


            {{-- Statut --}}
            <td class="whitespace-nowrap px-5 py-4">

                @if($entry->status === 'validated')

                    <span class="rounded-full
                                 bg-green-100
                                 px-3 py-1
                                 text-xs font-semibold
                                 text-green-700">
                        Validée
                    </span>

                @elseif($entry->status === 'rejected')

                    <span class="rounded-full
                                 bg-red-100
                                 px-3 py-1
                                 text-xs font-semibold
                                 text-red-700">
                        Rejetée
                    </span>

                @else

                    <span class="rounded-full
                                 bg-yellow-100
                                 px-3 py-1
                                 text-xs font-semibold
                                 text-yellow-700">
                        En attente
                    </span>

                @endif

            </td>


            {{-- Actions --}}
            <td class="whitespace-nowrap px-5 py-4">

                <div class="flex gap-2">

                    <a
                        href="{{ route(
                            'corpus.show',
                            $entry
                        ) }}"
                        class="rounded-lg bg-blue-50
                               px-3 py-2
                               text-xs font-semibold
                               text-blue-700
                               hover:bg-blue-100"
                    >
                        Voir
                    </a>

                    <a
                        href="{{ route(
                            'corpus.edit',
                            $entry
                        ) }}"
                        class="rounded-lg bg-gray-100
                               px-3 py-2
                               text-xs font-semibold
                               text-gray-700
                               hover:bg-gray-200"
                    >
                        Modifier
                    </a>

                </div>

            </td>

        </tr>

    @empty

        <tr>

            <td
                colspan="8"
                class="px-6 py-16
                       text-center text-gray-500"
            >
                Aucun résultat ne correspond aux filtres.
            </td>

        </tr>

    @endforelse

</tbody>

                </table>

            </div>


            {{-- Pagination --}}
            <div class="border-t border-gray-200 px-6 py-4">

                {{ $entries->links() }}

            </div>

        </div>

    </div>

</x-app-layout>