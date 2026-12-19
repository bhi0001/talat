<x-app-layout>

    <div class="mx-auto max-w-6xl">

        <div class="mb-8">

            <h1 class="text-3xl font-bold text-gray-900">
                Nouvelle expérience
            </h1>

            <p class="mt-2 text-gray-500">
                Enregistrer une configuration expérimentale
                pour un futur entraînement KÉLOU.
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
            action="{{ route('models.store') }}"
            class="rounded-2xl border border-gray-200
                   bg-white p-8 shadow-sm"
        >

            @csrf


            {{-- Identification --}}
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                <div>

                    <label
                        for="name"
                        class="text-sm font-semibold text-gray-700"
                    >
                        Nom du modèle *
                    </label>

                    <input
                        id="name"
                        name="name"
                        type="text"
                        required
                        value="{{ old('name') }}"
                        placeholder="Ex. KÉLOU Transformer"
                        class="mt-2 w-full rounded-xl border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                    >

                </div>


                <div>

                    <label
                        for="version"
                        class="text-sm font-semibold text-gray-700"
                    >
                        Version
                    </label>

                    <input
                        id="version"
                        name="version"
                        type="text"
                        value="{{ old('version', 'v1') }}"
                        class="mt-2 w-full rounded-xl border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                    >

                </div>

            </div>


            {{-- Architecture --}}
            <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-3">

                <div>

                    <label
                        for="architecture"
                        class="text-sm font-semibold text-gray-700"
                    >
                        Architecture *
                    </label>

                    <select
                        id="architecture"
                        name="architecture"
                        required
                        class="mt-2 w-full rounded-xl border-gray-300"
                    >

                        <option value="">
                            Choisir une architecture
                        </option>

                        @foreach([
                            'seq2seq_lstm' => 'Seq2Seq LSTM',
                            'seq2seq_attention' => 'Seq2Seq + Attention',
                            'transformer' => 'Transformer',
                            'mbart' => 'mBART',
                            'nllb' => 'NLLB',
                            'other' => 'Autre',
                        ] as $value => $label)

                            <option
                                value="{{ $value }}"
                                @selected(
                                    old('architecture') === $value
                                )
                            >
                                {{ $label }}
                            </option>

                        @endforeach

                    </select>

                </div>


                <div>

                    <label
                        for="framework"
                        class="text-sm font-semibold text-gray-700"
                    >
                        Framework
                    </label>

                    <select
                        id="framework"
                        name="framework"
                        class="mt-2 w-full rounded-xl border-gray-300"
                    >

                        @foreach([
                            '' => 'Non défini',
                            'pytorch' => 'PyTorch',
                            'tensorflow' => 'TensorFlow',
                            'transformers' => 'Hugging Face Transformers',
                        ] as $value => $label)

                            <option
                                value="{{ $value }}"
                                @selected(
                                    old('framework') === $value
                                )
                            >
                                {{ $label }}
                            </option>

                        @endforeach

                    </select>

                </div>


                <div>

                    <label
                        for="dataset_version_id"
                        class="text-sm font-semibold text-gray-700"
                    >
                        Dataset
                    </label>

                    <select
                        id="dataset_version_id"
                        name="dataset_version_id"
                        class="mt-2 w-full rounded-xl border-gray-300"
                    >

                        <option value="">
                            Aucun dataset sélectionné
                        </option>

                        @foreach($datasetVersions as $dataset)

                            <option
                                value="{{ $dataset->id }}"
                                @selected(
                                    old('dataset_version_id')
                                    == $dataset->id
                                )
                            >
                                {{ $dataset->name }}
                                —
                                {{ number_format(
                                    $dataset->total_entries,
                                    0,
                                    ',',
                                    ' '
                                ) }}
                                paires
                            </option>

                        @endforeach

                    </select>

                </div>

            </div>


            {{-- Langues --}}
            <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">

                <div>

                    <label
                        for="source_language"
                        class="text-sm font-semibold text-gray-700"
                    >
                        Langue source
                    </label>

                    <input
                        id="source_language"
                        name="source_language"
                        type="text"
                        required
                        readonly
                        value="{{ old(
                            'source_language',
                            'ar_td_latin'
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300 bg-gray-50"
                    >

                </div>


                <div>

                    <label
                        for="target_language"
                        class="text-sm font-semibold text-gray-700"
                    >
                        Langue cible
                    </label>

                    <input
                        id="target_language"
                        name="target_language"
                        type="text"
                        required
                        readonly
                        value="{{ old(
                            'target_language',
                            'fr'
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300 bg-gray-50"
                    >

                </div>

            </div>


            {{-- Hyperparamètres principaux --}}
            <div class="mt-8">

                <h2 class="text-lg font-bold text-gray-900">
                    Hyperparamètres
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Ces valeurs pourront être ajustées pour chaque expérience.
                </p>

            </div>


            <div class="mt-5 grid grid-cols-1 gap-6
                        sm:grid-cols-2 xl:grid-cols-4">

                <div>
                    <label class="text-sm font-semibold text-gray-700">
                        Epochs
                    </label>

                    <input
                        type="number"
                        name="epochs"
                        min="1"
                        value="{{ old('epochs', $defaults['training']['epochs']) }}"
                        class="mt-2 w-full rounded-xl border-gray-300"
                    >
                </div>


                <div>
                    <label class="text-sm font-semibold text-gray-700">
                        Batch size
                    </label>

                    <input
                        type="number"
                        name="batch_size"
                        min="1"
                        value="{{ old('batch_size', $defaults['training']['batch_size']) }}"
                        class="mt-2 w-full rounded-xl border-gray-300"
                    >
                </div>


                <div>
                    <label class="text-sm font-semibold text-gray-700">
                        Learning rate
                    </label>

                    <input
                        type="number"
                        name="learning_rate"
                        step="0.000001"
                        min="0.000001"
                        value="{{ old('learning_rate', $defaults['training']['learning_rate']) }}"
                        class="mt-2 w-full rounded-xl border-gray-300"
                    >
                </div>


                <div>
                    <label class="text-sm font-semibold text-gray-700">
                        Seed
                    </label>

                    <input
                        type="number"
                        name="seed"
                        min="0"
                        value="{{ old('seed', $defaults['dataset']['seed']) }}"
                        class="mt-2 w-full rounded-xl border-gray-300"
                    >
                </div>

            </div>


            {{-- Architecture avancée --}}
            <div class="mt-6 grid grid-cols-1 gap-6
                        sm:grid-cols-2 xl:grid-cols-5">

                <div>
                    <label class="text-sm font-semibold text-gray-700">
                        Embedding dim.
                    </label>

                    <input
                        type="number"
                        name="embedding_dim"
                        min="1"
                        value="{{ old('embedding_dim', $defaults['training']['embedding_dim']) }}"
                        class="mt-2 w-full rounded-xl border-gray-300"
                    >
                </div>


                <div>
                    <label class="text-sm font-semibold text-gray-700">
                        Hidden dim.
                    </label>

                    <input
                        type="number"
                        name="hidden_dim"
                        min="1"
                        value="{{ old('hidden_dim', $defaults['training']['hidden_dim']) }}"
                        class="mt-2 w-full rounded-xl border-gray-300"
                    >
                </div>


                <div>
                    <label class="text-sm font-semibold text-gray-700">
                        Couches
                    </label>

                    <input
                        type="number"
                        name="num_layers"
                        min="1"
                        value="{{ old('num_layers', $defaults['training']['num_layers']) }}"
                        class="mt-2 w-full rounded-xl border-gray-300"
                    >
                </div>


                <div>
                    <label class="text-sm font-semibold text-gray-700">
                        Têtes attention
                    </label>

                    <input
                        type="number"
                        name="num_heads"
                        min="1"
                        value="{{ old('num_heads', $defaults['training']['num_heads']) }}"
                        class="mt-2 w-full rounded-xl border-gray-300"
                    >
                </div>


                <div>
                    <label class="text-sm font-semibold text-gray-700">
                        Dropout
                    </label>

                    <input
                        type="number"
                        name="dropout"
                        min="0"
                        max="1"
                        step="0.01"
                        value="{{ old('dropout', $defaults['training']['dropout']) }}"
                        class="mt-2 w-full rounded-xl border-gray-300"
                    >
                </div>

            </div>


            {{-- Description --}}
            <div class="mt-8">

                <label
                    for="description"
                    class="text-sm font-semibold text-gray-700"
                >
                    Description scientifique
                </label>

                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    class="mt-2 w-full rounded-xl border-gray-300"
                    placeholder="Objectif de cette expérience..."
                >{{ old('description') }}</textarea>

            </div>


            <div class="mt-6">

                <label
                    for="notes"
                    class="text-sm font-semibold text-gray-700"
                >
                    Notes
                </label>

                <textarea
                    id="notes"
                    name="notes"
                    rows="3"
                    class="mt-2 w-full rounded-xl border-gray-300"
                >{{ old('notes') }}</textarea>

            </div>


            {{-- Information scientifique --}}
            <div class="mt-8 rounded-xl border border-blue-200
                        bg-blue-50 p-5">

                <p class="font-semibold text-blue-800">
                    Expérience reproductible
                </p>

                <p class="mt-2 text-sm leading-6 text-blue-700">
                    La création de cette fiche ne lance pas encore
                    l’entraînement. Elle enregistre la configuration
                    expérimentale afin de pouvoir comparer ultérieurement
                    plusieurs modèles sur le même dataset.
                </p>

            </div>


            {{-- Actions --}}
            <div class="mt-8 flex flex-col-reverse gap-3
                        sm:flex-row sm:justify-end">

                <a
                    href="{{ route('models.index') }}"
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
                           px-6 py-3 text-sm
                           font-semibold text-white
                           hover:bg-blue-700"
                >
                    Créer l’expérience
                </button>

            </div>

        </form>

    </div>

</x-app-layout>