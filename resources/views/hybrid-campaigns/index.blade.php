<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Campagnes hybrides KÉLOU') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="p-6">

                    <h3 class="text-lg font-semibold mb-2">
                        Évaluations scientifiques hybrides
                    </h3>

                    <p class="text-gray-600 mb-6">
                        Comparaison du Transformer avec les
                        configurations hybrides H1, H2, H3 et H4.
                    </p>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left">ID</th>
                                    <th class="px-4 py-3 text-left">Campagne</th>
                                    <th class="px-4 py-3 text-left">Partition</th>
                                    <th class="px-4 py-3 text-left">Statut</th>
                                    <th class="px-4 py-3 text-left">Date</th>
                                    <th class="px-4 py-3 text-left">Action</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200">
                                @forelse ($campaigns as $campaign)
                                    <tr>
                                        <td class="px-4 py-3">
                                            {{ $campaign->id }}
                                        </td>

                                        <td class="px-4 py-3">
                                            {{ $campaign->name }}
                                        </td>

                                        <td class="px-4 py-3">
                                            {{ $campaign->evaluation_split }}
                                        </td>

                                        <td class="px-4 py-3">
                                            <span @class([
                                                'px-3 py-1 rounded-full text-sm font-medium',
                                                'bg-green-100 text-green-800' => $campaign->status === 'completed',
                                                'bg-yellow-100 text-yellow-800' => $campaign->status === 'running',
                                                'bg-red-100 text-red-800' => $campaign->status === 'failed',
                                                'bg-gray-100 text-gray-800' => !in_array(
                                                    $campaign->status,
                                                    ['completed', 'running', 'failed'],
                                                    true
                                                ),
                                            ])>
                                                {{ $campaign->status }}
                                            </span>
                                        </td>

                                        <td class="px-4 py-3">
                                            {{ $campaign->created_at?->format('d/m/Y H:i') }}
                                        </td>

                                        <td class="px-4 py-3">
                                            <a
                                                href="{{ route('hybrid-campaigns.show', $campaign) }}"
                                                class="text-indigo-600 hover:underline"
                                            >
                                                Voir les résultats
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-6 text-center">
                                            Aucune campagne hybride disponible.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-6">
                        {{ $campaigns->links() }}
                    </div>

                </div>
            </div>

        </div>
    </div>
</x-app-layout>