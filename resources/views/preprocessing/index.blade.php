<x-app-layout>

    <div class="mx-auto max-w-6xl">

        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">
                Prétraitement NLP
            </h1>

            <p class="mt-2 text-gray-500">
                Préparez une version reproductible du dataset
                pour l'entraînement des modèles.
            </p>
        </div>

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

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

            <form
                method="POST"
                action="{{ route('preprocessing.store') }}"
                class="rounded-2xl border border-gray-200
                       bg-white p-8 shadow-sm"
            >
                @csrf

                <h2 class="text-lg font-bold text-gray-900">
                    Nouveau prétraitement
                </h2>

                <div class="mt-6">
                    <label class="text-sm font-semibold text-gray-700">
                        Version du dataset
                    </label>

                    <select
                        name="dataset_version_id"
                        required
                        class="mt-2 w-full rounded-xl border-gray-300"
                    >
                        <option value="">
                            Sélectionner une version
                        </option>

                        @foreach($versions as $version)
                            <option value="{{ $version->id }}">
                                {{ $version->name }}
                                — {{ $version->total_entries }} paires
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mt-6 space-y-4">

                    <label class="flex items-center gap-3">
                        <input
                            type="checkbox"
                            name="normalize_spaces"
                            value="1"
                            checked
                            class="rounded border-gray-300"
                        >
                        <span class="text-sm text-gray-700">
                            Normaliser les espaces
                        </span>
                    </label>

                    <label class="flex items-center gap-3">
                        <input
                            type="checkbox"
                            name="lowercase_source"
                            value="1"
                            class="rounded border-gray-300"
                        >
                        <span class="text-sm text-gray-700">
                            Mettre la source en minuscules
                        </span>
                    </label>

                    <label class="flex items-center gap-3">
                        <input
                            type="checkbox"
                            name="lowercase_target"
                            value="1"
                            class="rounded border-gray-300"
                        >
                        <span class="text-sm text-gray-700">
                            Mettre la cible française en minuscules
                        </span>
                    </label>

                </div>

                <button
                    type="submit"
                    class="mt-8 w-full rounded-xl bg-blue-600
                           px-6 py-3 text-sm font-semibold
                           text-white hover:bg-blue-700"
                >
                    Lancer le prétraitement
                </button>
            </form>


            <div class="rounded-2xl border border-gray-200
                        bg-white p-8 shadow-sm">

                <h2 class="text-lg font-bold text-gray-900">
                    Règles actuellement appliquées
                </h2>

                <div class="mt-6 space-y-4 text-sm text-gray-700">

                    <p>
                        ✓ Conservation du corpus original
                    </p>

                    <p>
                        ✓ Détection des phrases de moins de 5 mots
                    </p>

                    <p>
                        ✓ Détection des champs vides
                    </p>

                    <p>
                        ✓ Contrôle du rapport de longueur source/cible
                    </p>

                    <p>
                        ✓ Contrôle UTF-8
                    </p>

                    <p>
                        ✓ Conservation du split Train / Validation / Test
                    </p>

                </div>

            </div>

        </div>


        <div class="mt-8 overflow-hidden rounded-2xl
                    border border-gray-200 bg-white shadow-sm">

            <div class="border-b border-gray-200 px-6 py-5">
                <h2 class="text-lg font-bold text-gray-900">
                    Historique des prétraitements
                </h2>
            </div>

            <div class="divide-y divide-gray-100">

                @forelse($runs as $run)

                    <div class="flex flex-col gap-3 px-6 py-5
                                md:flex-row md:items-center
                                md:justify-between">

                        <div>
                            <p class="font-semibold text-gray-900">
                                {{ $run->name }}
                            </p>

                            <p class="mt-1 text-sm text-gray-500">
                                {{ $run->processed_entries }}
                                traitées —
                                {{ $run->flagged_entries }}
                                signalées
                            </p>
                        </div>

                        <a
                            href="{{ route('preprocessing.show', $run) }}"
                            class="text-sm font-semibold text-blue-600"
                        >
                            Voir le résultat →
                        </a>

                    </div>

                @empty

                    <div class="px-6 py-10 text-center text-gray-500">
                        Aucun prétraitement exécuté.
                    </div>

                @endforelse

            </div>

        </div>

    </div>

</x-app-layout>