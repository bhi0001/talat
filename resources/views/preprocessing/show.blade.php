<x-app-layout>

    <div class="mx-auto max-w-6xl">

        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">
                Résultat du prétraitement
            </h1>

            <p class="mt-2 text-gray-500">
                {{ $run->name }}
            </p>
        </div>

        @if(session('success'))
            <div class="mb-6 rounded-xl border border-green-200
                        bg-green-50 p-4 text-green-700">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">

            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">
                    Traitées
                </p>
                <p class="mt-2 text-2xl font-bold">
                    {{ $run->processed_entries }}
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">
                    Signalées
                </p>
                <p class="mt-2 text-2xl font-bold text-yellow-600">
                    {{ $stats['flagged'] }}
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">
                    Propres
                </p>
                <p class="mt-2 text-2xl font-bold text-green-600">
                    {{ $stats['clean'] }}
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200
                        bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">
                    Dataset
                </p>
                <p class="mt-2 text-sm font-semibold">
                    {{ $run->datasetVersion?->name }}
                </p>
            </div>

        </div>

        <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3">

            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">
                <p class="text-sm text-gray-500">Train</p>
                <p class="mt-2 text-2xl font-bold">
                    {{ $stats['train'] }}
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">
                <p class="text-sm text-gray-500">Validation</p>
                <p class="mt-2 text-2xl font-bold">
                    {{ $stats['validation'] }}
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">
                <p class="text-sm text-gray-500">Test</p>
                <p class="mt-2 text-2xl font-bold">
                    {{ $stats['test'] }}
                </p>
            </div>

        </div>

        <div class="mt-8 rounded-2xl border border-gray-200
                    bg-white p-6 shadow-sm">

            <h2 class="text-lg font-bold text-gray-900">
                Statistiques linguistiques
            </h2>

            <div class="mt-5 grid grid-cols-1 gap-6 md:grid-cols-2">

                <div>
                    <p class="text-sm text-gray-500">
                        Moyenne de mots côté source
                    </p>
                    <p class="mt-1 text-xl font-bold">
                        {{ $stats['avg_source_words'] }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">
                        Moyenne de mots côté français
                    </p>
                    <p class="mt-1 text-xl font-bold">
                        {{ $stats['avg_target_words'] }}
                    </p>
                </div>

            </div>

        </div>

        <div class="mt-8 overflow-hidden rounded-2xl
                    border border-gray-200 bg-white shadow-sm">

            <div class="border-b border-gray-200 px-6 py-5">
                <h2 class="text-lg font-bold text-gray-900">
                    Paires signalées
                </h2>
            </div>

            <div class="overflow-x-auto">

                <table class="min-w-full divide-y divide-gray-200">

                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-4 text-left text-xs
                                       font-semibold uppercase text-gray-500">
                                ID
                            </th>

                            <th class="px-5 py-4 text-left text-xs
                                       font-semibold uppercase text-gray-500">
                                Source
                            </th>

                            <th class="px-5 py-4 text-left text-xs
                                       font-semibold uppercase text-gray-500">
                                Français
                            </th>

                            <th class="px-5 py-4 text-left text-xs
                                       font-semibold uppercase text-gray-500">
                                Split
                            </th>

                            <th class="px-5 py-4 text-left text-xs
                                       font-semibold uppercase text-gray-500">
                                Motif
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">

                        @forelse($flaggedEntries as $entry)

                            <tr>
                                <td class="px-5 py-4 text-sm text-gray-500">
                                    {{ $entry->corpus_entry_id }}
                                </td>

                                <td class="px-5 py-4 text-sm text-gray-800">
                                    {{ $entry->source_text }}
                                </td>

                                <td class="px-5 py-4 text-sm text-gray-700">
                                    {{ $entry->target_text }}
                                </td>

                                <td class="px-5 py-4 text-sm text-gray-600">
                                    {{ $entry->split }}
                                </td>

                                <td class="px-5 py-4 text-xs text-red-600">

                                    @php
                                        $reason = $entry->flag_reason;

                                        if (is_array($reason)) {
                                            $reason = implode(', ', array_map(
                                                fn ($item) => is_scalar($item)
                                                    ? (string) $item
                                                    : json_encode(
                                                        $item,
                                                        JSON_UNESCAPED_UNICODE |
                                                        JSON_UNESCAPED_SLASHES
                                                    ),
                                                $reason
                                            ));
                                        } elseif (is_object($reason)) {
                                            $reason = json_encode(
                                                $reason,
                                                JSON_UNESCAPED_UNICODE |
                                                JSON_UNESCAPED_SLASHES
                                            );
                                        }
                                    @endphp

                                    {{ $reason ?? 'Aucun motif précisé' }}

                                </td>
                            </tr>

                        @empty

                            <tr>
                                <td colspan="5"
                                    class="px-6 py-10 text-center text-gray-500">
                                    Aucune anomalie détectée.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            <div class="border-t border-gray-200 px-6 py-4">
                {{ $flaggedEntries->links() }}
            </div>

        </div>

    </div>

</x-app-layout>