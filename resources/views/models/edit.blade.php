<x-app-layout>

    <div class="mx-auto max-w-6xl">

        {{-- =========================================================
             EN-TÊTE
        ========================================================== --}}
        <div class="mb-8">

            <h1 class="text-3xl font-bold text-gray-900">
                Modifier l’expérience
            </h1>

            <p class="mt-2 text-gray-500">
                Mettre à jour la configuration de l’expérience
                de traduction KÉLOU.
            </p>

        </div>


        {{-- =========================================================
             ERREURS DE VALIDATION
        ========================================================== --}}
        @if($errors->any())

            <div class="mb-6 rounded-xl
                        border border-red-200
                        bg-red-50 p-4">

                <p class="font-semibold text-red-700">
                    Certaines informations doivent être corrigées.
                </p>

                <ul class="mt-2 list-disc pl-5
                           text-sm text-red-600">

                    @foreach($errors->all() as $error)

                        <li>
                            {{ $error }}
                        </li>

                    @endforeach

                </ul>

            </div>

        @endif


        {{-- =========================================================
             MESSAGE ERREUR SESSION
        ========================================================== --}}
        @if(session('error'))

            <div class="mb-6 rounded-xl
                        border border-red-200
                        bg-red-50 p-4
                        text-red-700">

                {{ session('error') }}

            </div>

        @endif


        {{-- =========================================================
             FORMULAIRE
        ========================================================== --}}
        <form
            method="POST"
            action="{{ route('models.update', $model) }}"
            class="rounded-2xl
                   border border-gray-200
                   bg-white p-8 shadow-sm"
        >

            @csrf
            @method('PATCH')


            {{-- =====================================================
                 IDENTIFICATION
            ====================================================== --}}
            <div>

                <h2 class="text-lg font-bold text-gray-900">
                    Identification
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Informations générales de l’expérience.
                </p>

            </div>


            <div class="mt-5 grid grid-cols-1
                        gap-6 md:grid-cols-2">

                {{-- Nom --}}
                <div>

                    <label
                        for="name"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Nom du modèle *
                    </label>

                    <input
                        id="name"
                        name="name"
                        type="text"
                        required
                        value="{{ old(
                            'name',
                            $model->name
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                    >

                </div>


                {{-- Version --}}
                <div>

                    <label
                        for="version"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Version
                    </label>

                    <input
                        id="version"
                        name="version"
                        type="text"
                        value="{{ old(
                            'version',
                            $model->version
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                    >

                </div>

            </div>


            {{-- =====================================================
                 ARCHITECTURE / FRAMEWORK / DATASET
            ====================================================== --}}
            <div class="mt-8">

                <h2 class="text-lg font-bold text-gray-900">
                    Architecture et dataset
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Définissez l’architecture, le framework
                    et la version du dataset utilisée.
                </p>

            </div>


            <div class="mt-5 grid grid-cols-1
                        gap-6 md:grid-cols-3">

                {{-- Architecture --}}
                <div>

                    <label
                        for="architecture"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Architecture *
                    </label>

                    <select
                        id="architecture"
                        name="architecture"
                        required
                        class="mt-2 w-full rounded-xl
                               border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                    >

                        <option value="">
                            Choisir une architecture
                        </option>

                        @foreach([
                            'seq2seq_lstm'
                                => 'Seq2Seq LSTM',

                            'seq2seq_attention'
                                => 'Seq2Seq + Attention',

                            'transformer'
                                => 'Transformer',

                            'mbart'
                                => 'mBART',

                            'nllb'
                                => 'NLLB',

                            'other'
                                => 'Autre',
                        ] as $value => $label)

                            <option
                                value="{{ $value }}"
                                @selected(
                                    old(
                                        'architecture',
                                        $model->architecture
                                    ) === $value
                                )
                            >
                                {{ $label }}
                            </option>

                        @endforeach

                    </select>

                </div>


                {{-- Framework --}}
                <div>

                    <label
                        for="framework"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Framework
                    </label>

                    <select
                        id="framework"
                        name="framework"
                        class="mt-2 w-full rounded-xl
                               border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                    >

                        @foreach([
                            ''
                                => 'Non défini',

                            'pytorch'
                                => 'PyTorch',

                            'tensorflow'
                                => 'TensorFlow',

                            'transformers'
                                => 'Hugging Face Transformers',
                        ] as $value => $label)

                            <option
                                value="{{ $value }}"
                                @selected(
                                    old(
                                        'framework',
                                        $model->framework
                                    ) === $value
                                )
                            >
                                {{ $label }}
                            </option>

                        @endforeach

                    </select>

                </div>


                {{-- Dataset --}}
                <div>

                    <label
                        for="dataset_version_id"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Dataset
                    </label>

                    <select
                        id="dataset_version_id"
                        name="dataset_version_id"
                        class="mt-2 w-full rounded-xl
                               border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                    >

                        <option value="">
                            Aucun dataset sélectionné
                        </option>

                        @foreach($datasetVersions as $dataset)

                            <option
                                value="{{ $dataset->id }}"
                                @selected(
                                    old(
                                        'dataset_version_id',
                                        $model->dataset_version_id
                                    ) == $dataset->id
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

                    <p class="mt-2 text-xs text-gray-500">
                        Ce dataset sera utilisé pour
                        Train / Validation / Test.
                    </p>

                </div>

            </div>


            {{-- =====================================================
                 LANGUES
            ====================================================== --}}
            <div class="mt-8">

                <h2 class="text-lg font-bold text-gray-900">
                    Langues
                </h2>

            </div>


            <div class="mt-5 grid grid-cols-1
                        gap-6 md:grid-cols-2">

                {{-- Source --}}
                <div>

                    <label
                        for="source_language"
                        class="text-sm font-semibold
                               text-gray-700"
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
                            $model->source_language
                                ?? 'ar_td_latin'
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300
                               bg-gray-50"
                    >

                    <p class="mt-2 text-xs text-gray-500">
                        Arabe tchadien romanisé.
                    </p>

                </div>


                {{-- Cible --}}
                <div>

                    <label
                        for="target_language"
                        class="text-sm font-semibold
                               text-gray-700"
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
                            $model->target_language
                                ?? 'fr'
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300
                               bg-gray-50"
                    >

                    <p class="mt-2 text-xs text-gray-500">
                        Français.
                    </p>

                </div>

            </div>


            {{-- =====================================================
                 HYPERPARAMÈTRES
            ====================================================== --}}
            <div class="mt-8">

                <h2 class="text-lg font-bold text-gray-900">
                    Hyperparamètres
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Paramètres utilisés lors de l’entraînement.
                </p>

            </div>


            <div class="mt-5 grid grid-cols-1
                        gap-6 sm:grid-cols-2
                        xl:grid-cols-4">

                {{-- Epochs --}}
                <div>

                    <label
                        for="epochs"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Epochs
                    </label>

                    <input
                        id="epochs"
                        type="number"
                        name="epochs"
                        min="1"
                        value="{{ old(
                            'epochs',
                            $model->epochs
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300"
                    >

                </div>


                {{-- Batch --}}
                <div>

                    <label
                        for="batch_size"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Batch size
                    </label>

                    <input
                        id="batch_size"
                        type="number"
                        name="batch_size"
                        min="1"
                        value="{{ old(
                            'batch_size',
                            $model->batch_size
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300"
                    >

                </div>


                {{-- Learning rate --}}
                <div>

                    <label
                        for="learning_rate"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Learning rate
                    </label>

                    <input
                        id="learning_rate"
                        type="number"
                        name="learning_rate"
                        step="0.000001"
                        min="0.000001"
                        value="{{ old(
                            'learning_rate',
                            $model->learning_rate
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300"
                    >

                </div>


                {{-- Seed --}}
                <div>

                    <label
                        for="seed"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Seed
                    </label>

                    <input
                        id="seed"
                        type="number"
                        name="seed"
                        min="0"
                        value="{{ old(
                            'seed',
                            $model->seed
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300"
                    >

                </div>

            </div>


            {{-- =====================================================
                 PARAMÈTRES ARCHITECTURE
            ====================================================== --}}
            <div class="mt-6 grid grid-cols-1
                        gap-6 sm:grid-cols-2
                        xl:grid-cols-5">

                {{-- Embedding --}}
                <div>

                    <label
                        for="embedding_dim"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Embedding dim.
                    </label>

                    <input
                        id="embedding_dim"
                        type="number"
                        name="embedding_dim"
                        min="1"
                        value="{{ old(
                            'embedding_dim',
                            $model->embedding_dim
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300"
                    >

                </div>


                {{-- Hidden --}}
                <div>

                    <label
                        for="hidden_dim"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Hidden dim.
                    </label>

                    <input
                        id="hidden_dim"
                        type="number"
                        name="hidden_dim"
                        min="1"
                        value="{{ old(
                            'hidden_dim',
                            $model->hidden_dim
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300"
                    >

                </div>


                {{-- Couches --}}
                <div>

                    <label
                        for="num_layers"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Couches
                    </label>

                    <input
                        id="num_layers"
                        type="number"
                        name="num_layers"
                        min="1"
                        value="{{ old(
                            'num_layers',
                            $model->num_layers
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300"
                    >

                </div>


                {{-- Heads --}}
                <div>

                    <label
                        for="num_heads"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Têtes attention
                    </label>

                    <input
                        id="num_heads"
                        type="number"
                        name="num_heads"
                        min="1"
                        value="{{ old(
                            'num_heads',
                            $model->num_heads
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300"
                    >

                    <p class="mt-2 text-xs text-gray-500">
                        Principalement pour Transformer.
                    </p>

                </div>


                {{-- Dropout --}}
                <div>

                    <label
                        for="dropout"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Dropout
                    </label>

                    <input
                        id="dropout"
                        type="number"
                        name="dropout"
                        min="0"
                        max="1"
                        step="0.01"
                        value="{{ old(
                            'dropout',
                            $model->dropout
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300"
                    >

                </div>

            </div>


            {{-- =====================================================
                 DESCRIPTION
            ====================================================== --}}
            <div class="mt-8">

                <label
                    for="description"
                    class="text-sm font-semibold
                           text-gray-700"
                >
                    Description scientifique
                </label>

                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    class="mt-2 w-full rounded-xl
                           border-gray-300
                           focus:border-blue-500
                           focus:ring-blue-500"
                >{{ old(
                    'description',
                    $model->description
                ) }}</textarea>

            </div>


            {{-- =====================================================
                 NOTES
            ====================================================== --}}
            <div class="mt-6">

                <label
                    for="notes"
                    class="text-sm font-semibold
                           text-gray-700"
                >
                    Notes
                </label>

                <textarea
                    id="notes"
                    name="notes"
                    rows="3"
                    class="mt-2 w-full rounded-xl
                           border-gray-300
                           focus:border-blue-500
                           focus:ring-blue-500"
                >{{ old(
                    'notes',
                    $model->notes
                ) }}</textarea>

            </div>


            {{-- =====================================================
                 INFORMATIONS SYSTÈME
            ====================================================== --}}
            <div class="mt-8 rounded-xl
                        border border-gray-200
                        bg-gray-50 p-5">

                <h2 class="font-bold text-gray-900">
                    Informations de l’expérience
                </h2>

                <div class="mt-4 grid grid-cols-1
                            gap-5 sm:grid-cols-3">

                    <div>

                        <p class="text-xs uppercase
                                  text-gray-400">
                            Identifiant
                        </p>

                        <p class="mt-1 font-semibold
                                  text-gray-700">
                            {{ $model->id }}
                        </p>

                    </div>


                    <div>

                        <p class="text-xs uppercase
                                  text-gray-400">
                            Statut actuel
                        </p>

                        <p class="mt-1 font-semibold
                                  text-gray-700">
                            {{ ucfirst(
                                $model->status
                            ) }}
                        </p>

                    </div>


                    <div>

                        <p class="text-xs uppercase
                                  text-gray-400">
                            Créée le
                        </p>

                        <p class="mt-1 font-semibold
                                  text-gray-700">

                            {{ $model->created_at?->format(
                                'd/m/Y H:i'
                            ) ?? '—' }}

                        </p>

                    </div>

                </div>

            </div>


            {{-- =====================================================
                 AVERTISSEMENT
            ====================================================== --}}
            @if($model->status === 'completed')

                <div class="mt-6 rounded-xl
                            border border-yellow-200
                            bg-yellow-50 p-5">

                    <p class="font-semibold text-yellow-800">
                        Attention
                    </p>

                    <p class="mt-2 text-sm
                              leading-6 text-yellow-700">
                        Cette expérience a déjà été entraînée.
                        Modifier sa configuration peut rendre
                        les anciennes métriques incohérentes
                        avec la nouvelle configuration.
                    </p>

                </div>

            @endif


            {{-- =====================================================
                 ACTIONS
            ====================================================== --}}
            <div class="mt-8 flex flex-col-reverse
                        gap-3 sm:flex-row
                        sm:justify-end">

                <a
                    href="{{ route(
                        'models.show',
                        $model
                    ) }}"
                    class="rounded-xl
                           border border-gray-300
                           px-5 py-3
                           text-center text-sm
                           font-semibold text-gray-700
                           hover:bg-gray-50"
                >
                    Annuler
                </a>


                <button
                    type="submit"
                    class="rounded-xl
                           bg-blue-600
                           px-6 py-3
                           text-sm font-semibold
                           text-white
                           hover:bg-blue-700"
                >
                    Enregistrer les modifications
                </button>

            </div>

        </form>

    </div>

</x-app-layout>