<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Résultats de la campagne hybride
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- Retour aux campagnes --}}
            <div class="mb-5">
                <a
                    href="{{ route('hybrid-campaigns.index') }}"
                    class="text-indigo-600 hover:underline"
                >
                    ← Retour aux campagnes
                </a>
            </div>

            {{-- Informations générales --}}
            <div class="bg-white shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">

                    <div class="flex flex-col lg:flex-row
                                lg:items-center lg:justify-between gap-4 mb-5">

                        <div>
                            <h3 class="text-xl font-bold text-gray-900">
                                {{ $campaign->name }}
                            </h3>

                            <p class="text-sm text-gray-500 mt-1">
                                Campagne hybride KÉLOU —
                                Transformer et configurations H1 à H4
                            </p>
                        </div>

                        {{-- Boutons des rapports scientifiques --}}
                        @if ($campaign->status === 'completed' && $results->isNotEmpty())
                            <div class="flex flex-wrap gap-3">

                                <a
                                    href="{{ route('hybrid-campaigns.report', $campaign) }}"
                                    class="inline-flex items-center justify-center
                                           rounded-lg bg-indigo-600 px-4 py-2
                                           text-sm font-semibold text-white
                                           hover:bg-indigo-700 transition"
                                >
                                    Consulter le rapport
                                </a>

                                <a
                                    href="{{ route('hybrid-campaigns.report.pdf', $campaign) }}"
                                    class="inline-flex items-center justify-center
                                           rounded-lg bg-green-600 px-4 py-2
                                           text-sm font-semibold text-white
                                           hover:bg-green-700 transition"
                                >
                                    Télécharger le PDF
                                </a>

                            </div>
                        @endif

                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                        <div>
                            <strong>Statut :</strong>
                            <span
                                class="{{ $campaign->status === 'completed'
                                    ? 'text-green-700 font-semibold'
                                    : ($campaign->status === 'failed'
                                        ? 'text-red-700 font-semibold'
                                        : 'text-amber-700 font-semibold') }}"
                            >
                                {{ $campaign->status }}
                            </span>
                        </div>

                        <div>
                            <strong>Dataset ID :</strong>
                            {{ $campaign->dataset_version_id }}
                        </div>

                        <div>
                            <strong>Modèle ID :</strong>
                            {{ $campaign->translation_model_id }}
                        </div>

                        <div>
                            <strong>Partition :</strong>
                            {{ $campaign->evaluation_split }}
                        </div>

                        <div>
                            <strong>Décodage :</strong>
                            {{ $campaign->decoding }}
                        </div>

                        <div>
                            <strong>Beam size :</strong>
                            {{ $campaign->beam_size }}
                        </div>

                        <div>
                            <strong>Longueur maximale :</strong>
                            {{ $campaign->max_length }}
                        </div>

                        <div>
                            <strong>Début :</strong>
                            {{ $campaign->started_at?->format('d/m/Y H:i:s') ?? '—' }}
                        </div>

                        <div>
                            <strong>Fin :</strong>
                            {{ $campaign->completed_at?->format('d/m/Y H:i:s') ?? '—' }}
                        </div>

                    </div>

                </div>
            </div>

            {{-- Tableau comparatif --}}
            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="p-6">

                    <h3 class="text-lg font-bold mb-4">
                        Comparaison scientifique : Transformer et H1–H4
                    </h3>

                    <div class="overflow-x-auto">

                        <table class="min-w-full divide-y divide-gray-200">

                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left">
                                        Configuration
                                    </th>

                                    <th class="px-4 py-3 text-right">
                                        BLEU ↑
                                    </th>

                                    <th class="px-4 py-3 text-right">
                                        chrF ↑
                                    </th>

                                    <th class="px-4 py-3 text-right">
                                        TER ↓
                                    </th>

                                    <th class="px-4 py-3 text-right">
                                        Traductions exactes
                                    </th>

                                    <th class="px-4 py-3 text-right">
                                        Couverture lexicale
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-200">

                                @forelse ($results as $result)
                                    <tr class="hover:bg-gray-50">

                                        <td class="px-4 py-3 font-semibold">
                                            {{ $result->configuration }}
                                        </td>

                                        <td class="px-4 py-3 text-right">
                                            {{ number_format($result->bleu_score, 4, ',', ' ') }}
                                        </td>

                                        <td class="px-4 py-3 text-right">
                                            {{ number_format($result->chrf_score, 4, ',', ' ') }}
                                        </td>

                                        <td class="px-4 py-3 text-right">
                                            {{ number_format($result->ter_score, 4, ',', ' ') }}
                                        </td>

                                        <td class="px-4 py-3 text-right">
                                            {{ $result->exact_matches }}
                                        </td>

                                        <td class="px-4 py-3 text-right">
                                            {{ $result->coverage_percent === null
                                                ? '—'
                                                : number_format(
                                                    $result->coverage_percent,
                                                    2,
                                                    ',',
                                                    ' '
                                                ) . ' %'
                                            }}
                                        </td>

                                    </tr>
                                @empty
                                    <tr>
                                        <td
                                            colspan="6"
                                            class="px-4 py-6 text-center text-gray-500"
                                        >
                                            Aucun résultat disponible.
                                        </td>
                                    </tr>
                                @endforelse

                            </tbody>
                        </table>

                    </div>

                    <p class="text-sm text-gray-500 mt-4">
                        BLEU et chrF : plus la valeur est élevée,
                        meilleure est la performance.
                        TER : plus la valeur est faible,
                        meilleure est la performance.
                    </p>

                </div>
            </div>

            {{-- Message d'erreur éventuel --}}
            @if ($campaign->status === 'failed' && $campaign->error_message)
                <div class="mt-6 bg-red-50 border border-red-200 rounded-lg p-5">
                    <h3 class="font-semibold text-red-800">
                        Erreur d'exécution
                    </h3>

                    <p class="text-red-700 mt-2">
                        {{ $campaign->error_message }}
                    </p>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>