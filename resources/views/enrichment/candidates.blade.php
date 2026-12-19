<x-app-layout>

    <div class="mx-auto max-w-7xl">

        <div class="mb-8 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">

            <div>
                <h1 class="text-3xl font-bold text-gray-900">
                    Candidats d’enrichissement
                </h1>

                <p class="mt-2 text-gray-500">
                    Examinez, filtrez et traitez les nouvelles paires avant leur intégration au corpus KÉLOU.
                </p>
            </div>

            <div class="flex flex-wrap gap-3">

                <a
                    href="{{ route('enrichment.import') }}"
                    class="rounded-xl border border-gray-300 bg-white
                           px-5 py-3 text-sm font-semibold text-gray-700
                           hover:bg-gray-50"
                >
                    Ajout manuel
                </a>

                <a
                    href="{{ route('enrichment.import.csv') }}"
                    class="rounded-xl bg-blue-600 px-5 py-3
                           text-sm font-semibold text-white
                           hover:bg-blue-700"
                >
                    Import CSV
                </a>

            </div>

        </div>


        @if(session('success'))

            <div class="mb-6 rounded-xl border border-green-200
                        bg-green-50 p-4 text-green-700">
                {{ session('success') }}
            </div>

        @endif


        @if(session('error'))

            <div class="mb-6 rounded-xl border border-red-200
                        bg-red-50 p-4 text-red-700">
                {{ session('error') }}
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


        {{-- Actions de masse --}}
        <div class="mb-6 rounded-2xl border border-gray-200
                    bg-white p-5 shadow-sm">

            <div class="flex flex-col gap-4 xl:flex-row
                        xl:items-end xl:justify-between">

                <div>

                    <h2 class="font-bold text-gray-900">
                        Traitement en masse
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Sélectionnez plusieurs candidats dans le tableau,
                        puis choisissez une action.
                    </p>

                </div>


                <div class="flex flex-wrap gap-3">

                    <button
                        type="button"
                        onclick="submitBulk('validate')"
                        class="rounded-xl bg-green-600 px-5 py-3
                               text-sm font-semibold text-white
                               hover:bg-green-700"
                    >
                        Valider la sélection
                    </button>


                    <button
                        type="button"
                        onclick="submitBulk('pending')"
                        class="rounded-xl bg-yellow-500 px-5 py-3
                               text-sm font-semibold text-white
                               hover:bg-yellow-600"
                    >
                        Remettre en attente
                    </button>

                </div>

            </div>


            {{-- Rejet en masse --}}
            <div class="mt-5 border-t border-gray-100 pt-5">

                <label
                    for="bulk_comment"
                    class="text-sm font-semibold text-gray-700"
                >
                    Motif du rejet en masse
                </label>

                <div class="mt-2 flex flex-col gap-3 lg:flex-row">

                    <textarea
                        id="bulk_comment"
                        rows="2"
                        placeholder="Motif obligatoire pour le rejet..."
                        class="flex-1 rounded-xl border-gray-300 text-sm"
                    ></textarea>

                    <button
                        type="button"
                        onclick="submitBulk('reject')"
                        class="rounded-xl bg-red-600 px-5 py-3
                               text-sm font-semibold text-white
                               hover:bg-red-700"
                    >
                        Rejeter la sélection
                    </button>

                </div>

            </div>

        </div>


        {{-- Formulaire invisible utilisé pour les actions de masse --}}
        <form
            id="bulk-form"
            method="POST"
            action=""
        >
            @csrf

            <div id="bulk-inputs"></div>

            <input
                type="hidden"
                id="bulk-comment-input"
                name="comment"
                value=""
            >

        </form>


        {{-- Tableau --}}
        <div class="overflow-hidden rounded-2xl
                    border border-gray-200
                    bg-white shadow-sm">

            <div class="overflow-x-auto">

                <table class="min-w-full divide-y divide-gray-200">

                    <thead class="bg-gray-50">

                        <tr>

                            <th class="px-4 py-4">

                                <input
                                    id="select-all"
                                    type="checkbox"
                                    class="rounded border-gray-300"
                                >

                            </th>

                            <th class="px-5 py-4 text-left text-xs
                                       font-semibold uppercase text-gray-500">
                                Référence
                            </th>

                            <th class="px-5 py-4 text-left text-xs
                                       font-semibold uppercase text-gray-500">
                                Source
                            </th>

                            <th class="px-5 py-4 text-left text-xs
                                       font-semibold uppercase text-gray-500">
                                Arabe tchadien romanisé
                            </th>

                            <th class="px-5 py-4 text-left text-xs
                                       font-semibold uppercase text-gray-500">
                                Français
                            </th>

                            <th class="px-5 py-4 text-left text-xs
                                       font-semibold uppercase text-gray-500">
                                Longueur
                            </th>

                            <th class="px-5 py-4 text-left text-xs
                                       font-semibold uppercase text-gray-500">
                                Qualité
                            </th>

                            <th class="px-5 py-4 text-left text-xs
                                       font-semibold uppercase text-gray-500">
                                Statut
                            </th>

                            <th class="px-5 py-4 text-left text-xs
                                       font-semibold uppercase text-gray-500">
                                Actions
                            </th>

                        </tr>

                    </thead>


                    <tbody class="divide-y divide-gray-100">

                        @forelse($candidates as $candidate)

                            <tr class="align-top hover:bg-gray-50">

                                <td class="px-4 py-4">

                                    <input
                                        type="checkbox"
                                        value="{{ $candidate->id }}"
                                        class="candidate-checkbox rounded border-gray-300"
                                    >

                                </td>


                                <td class="px-5 py-4 text-sm text-gray-600">

                                    {{ $candidate->external_reference ?? '—' }}

                                </td>


                                <td class="px-5 py-4 text-sm text-gray-600">

                                    <p class="font-semibold text-gray-800">
                                        {{ $candidate->batch?->source?->name ?? '—' }}
                                    </p>

                                    <p class="mt-1 text-xs text-gray-400">
                                        {{ $candidate->batch?->name ?? '—' }}
                                    </p>

                                </td>


                                <td class="max-w-sm px-5 py-4">

                                    <p class="text-sm font-medium text-gray-900">
                                        {{ $candidate->ar_td_latin }}
                                    </p>

                                    <p class="mt-2 text-xs text-gray-400">
                                        {{ $candidate->source_words }} mot(s)
                                    </p>

                                </td>


                                <td class="max-w-sm px-5 py-4">

                                    <p class="text-sm text-gray-700">
                                        {{ $candidate->fr }}
                                    </p>

                                    <p class="mt-2 text-xs text-gray-400">
                                        {{ $candidate->target_words }} mot(s)
                                    </p>

                                </td>


                                <td class="px-5 py-4">

                                    @switch($candidate->length_category)

                                        @case('short')
                                            <span class="rounded-full bg-yellow-100
                                                         px-3 py-1 text-xs font-semibold
                                                         text-yellow-700">
                                                Courte
                                            </span>
                                            @break

                                        @case('acceptable')
                                            <span class="rounded-full bg-cyan-100
                                                         px-3 py-1 text-xs font-semibold
                                                         text-cyan-700">
                                                Acceptable
                                            </span>
                                            @break

                                        @case('recommended')
                                            <span class="rounded-full bg-blue-100
                                                         px-3 py-1 text-xs font-semibold
                                                         text-blue-700">
                                                Recommandée
                                            </span>
                                            @break

                                        @case('rich')
                                            <span class="rounded-full bg-green-100
                                                         px-3 py-1 text-xs font-semibold
                                                         text-green-700">
                                                Riche
                                            </span>
                                            @break

                                        @case('long')
                                            <span class="rounded-full bg-orange-100
                                                         px-3 py-1 text-xs font-semibold
                                                         text-orange-700">
                                                Longue
                                            </span>
                                            @break

                                        @default
                                            <span class="rounded-full bg-red-100
                                                         px-3 py-1 text-xs font-semibold
                                                         text-red-700">
                                                Très longue
                                            </span>

                                    @endswitch

                                </td>


                                <td class="px-5 py-4">

                                    <p class="font-bold text-gray-900">
                                        {{ number_format(
                                            $candidate->quality_score ?? 0,
                                            0
                                        ) }}
                                    </p>

                                    @if($candidate->is_duplicate)

                                        <span class="mt-2 inline-block
                                                     rounded-full bg-red-100
                                                     px-3 py-1 text-xs font-semibold
                                                     text-red-700">
                                            Doublon
                                        </span>

                                    @endif

                                </td>


                                <td class="px-5 py-4">

                                    @if($candidate->status === 'validated')

                                        <span class="rounded-full bg-green-100
                                                     px-3 py-1 text-xs font-semibold
                                                     text-green-700">
                                            Validée
                                        </span>

                                    @elseif($candidate->status === 'rejected')

                                        <span class="rounded-full bg-red-100
                                                     px-3 py-1 text-xs font-semibold
                                                     text-red-700">
                                            Rejetée
                                        </span>

                                    @elseif($candidate->status === 'duplicate')

                                        <span class="rounded-full bg-gray-100
                                                     px-3 py-1 text-xs font-semibold
                                                     text-gray-600">
                                            Doublon
                                        </span>

                                    @else

                                        <span class="rounded-full bg-yellow-100
                                                     px-3 py-1 text-xs font-semibold
                                                     text-yellow-700">
                                            En attente
                                        </span>

                                    @endif

                                </td>


                                <td class="px-5 py-4">

                                    @if($candidate->status === 'pending')

                                        <div class="space-y-3">

                                            <form
                                                method="POST"
                                                action="{{ route(
                                                    'enrichment.candidates.validate',
                                                    $candidate
                                                ) }}"
                                            >
                                                @csrf

                                                <button
                                                    type="submit"
                                                    class="w-full rounded-lg
                                                           bg-green-600 px-3 py-2
                                                           text-xs font-semibold text-white
                                                           hover:bg-green-700"
                                                >
                                                    Valider
                                                </button>

                                            </form>


                                            <form
                                                method="POST"
                                                action="{{ route(
                                                    'enrichment.candidates.reject',
                                                    $candidate
                                                ) }}"
                                            >
                                                @csrf

                                                <textarea
                                                    name="comment"
                                                    rows="2"
                                                    required
                                                    placeholder="Motif du rejet..."
                                                    class="w-full rounded-lg
                                                           border-gray-300 text-xs"
                                                ></textarea>

                                                <button
                                                    type="submit"
                                                    class="mt-2 w-full rounded-lg
                                                           bg-red-600 px-3 py-2
                                                           text-xs font-semibold text-white
                                                           hover:bg-red-700"
                                                >
                                                    Rejeter
                                                </button>

                                            </form>

                                        </div>

                                    @elseif($candidate->status === 'validated')

                                        <div class="space-y-1">

                                            <span class="text-xs font-semibold
                                                         text-green-600">
                                                Intégrée au corpus
                                            </span>

                                            @if($candidate->corpus_entry_id)

                                                <a
                                                    href="{{ route(
                                                        'corpus.show',
                                                        $candidate->corpus_entry_id
                                                    ) }}"
                                                    class="block text-xs font-semibold
                                                           text-blue-600 hover:text-blue-800"
                                                >
                                                    Voir la paire →
                                                </a>

                                            @endif

                                        </div>

                                    @else

                                        <span class="text-xs text-gray-400">
                                            Traitée
                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="9"
                                    class="px-6 py-16 text-center text-gray-500"
                                >
                                    Aucun candidat d’enrichissement.
                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>


            @if($candidates->hasPages())

                <div class="border-t border-gray-200 px-6 py-4">
                    {{ $candidates->links() }}
                </div>

            @endif

        </div>

    </div>


    <script>
        document.addEventListener('DOMContentLoaded', function () {

            const selectAll = document.getElementById('select-all');

            if (selectAll) {
                selectAll.addEventListener('change', function () {

                    document
                        .querySelectorAll('.candidate-checkbox')
                        .forEach(function (checkbox) {
                            checkbox.checked = selectAll.checked;
                        });

                });
            }

        });


        function submitBulk(action) {

            const selected = Array.from(
                document.querySelectorAll(
                    '.candidate-checkbox:checked'
                )
            );

            if (selected.length === 0) {
                alert('Sélectionnez au moins un candidat.');
                return;
            }

            const form = document.getElementById('bulk-form');
            const inputs = document.getElementById('bulk-inputs');

            inputs.innerHTML = '';

            selected.forEach(function (checkbox) {

                const input = document.createElement('input');

                input.type = 'hidden';
                input.name = 'candidate_ids[]';
                input.value = checkbox.value;

                inputs.appendChild(input);
            });


            if (action === 'validate') {

                form.action =
                    "{{ route('enrichment.candidates.bulk.validate') }}";

            } else if (action === 'pending') {

                form.action =
                    "{{ route('enrichment.candidates.bulk.pending') }}";

            } else if (action === 'reject') {

                const comment =
                    document.getElementById('bulk_comment').value.trim();

                if (!comment) {
                    alert(
                        'Veuillez saisir un motif avant le rejet en masse.'
                    );
                    return;
                }

                document.getElementById(
                    'bulk-comment-input'
                ).value = comment;

                form.action =
                    "{{ route('enrichment.candidates.bulk.reject') }}";
            }

            form.submit();
        }
    </script>

</x-app-layout>