<x-app-layout>

    <div class="mx-auto max-w-7xl">

        {{-- ============================================================
             EN-TÊTE
        ============================================================ --}}

        <div class="mb-8">

            <h1 class="text-3xl font-bold text-gray-900">
                Paramètres KÉLOU
            </h1>

            <p class="mt-2 max-w-4xl text-gray-500">
                Configurez les valeurs par défaut utilisées pour la préparation
                des datasets, la tokenisation, l'entraînement et l'inférence.
                Les anciennes versions de datasets et les modèles déjà entraînés
                conservent leurs propres paramètres afin de garantir la
                reproductibilité scientifique.
            </p>

        </div>


        {{-- ============================================================
             MESSAGES
        ============================================================ --}}

        @if(session('success'))

            <div class="mb-6 rounded-xl
                        border border-green-200
                        bg-green-50 p-4
                        text-green-700">

                {{ session('success') }}

            </div>

        @endif


        @if($errors->any())

            <div class="mb-6 rounded-xl
                        border border-red-200
                        bg-red-50 p-4
                        text-red-700">

                <p class="font-semibold">
                    Certains paramètres sont invalides.
                </p>

                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">

                    @foreach($errors->all() as $error)

                        <li>
                            {{ $error }}
                        </li>

                    @endforeach

                </ul>

            </div>

        @endif


        <form
            method="POST"
            action="{{ route('settings.update') }}"
            class="space-y-8"
        >

            @csrf
            @method('PATCH')


            {{-- ========================================================
                 DATASET
            ======================================================== --}}

            <section class="rounded-2xl
                            border border-gray-200
                            bg-white p-6 shadow-sm">

                <div class="mb-6">

                    <h2 class="text-xl font-bold text-gray-900">
                        1. Dataset
                    </h2>

                    <p class="mt-2 text-sm text-gray-500">
                        Ces paramètres contrôlent la répartition des données
                        lors de la génération d'une nouvelle version du dataset.
                    </p>

                </div>


                <div class="grid grid-cols-1 gap-6 lg:grid-cols-4">

                    {{-- Train --}}
                    <div>

                        <label
                            for="train_ratio"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Train (%)
                        </label>

                        <input
                            id="train_ratio"
                            name="train_ratio"
                            type="number"
                            min="1"
                            max="98"
                            step="0.01"
                            value="{{ old(
                                'train_ratio',
                                $settings['dataset']['train_ratio'] * 100
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm
                                   focus:border-blue-500
                                   focus:ring-blue-500"
                            required
                        >

                        <p class="mt-2 text-xs leading-5 text-gray-500">
                            Ensemble utilisé pour apprendre les paramètres
                            internes du modèle.
                        </p>

                    </div>


                    {{-- Validation --}}
                    <div>

                        <label
                            for="validation_ratio"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Validation (%)
                        </label>

                        <input
                            id="validation_ratio"
                            name="validation_ratio"
                            type="number"
                            min="1"
                            max="98"
                            step="0.01"
                            value="{{ old(
                                'validation_ratio',
                                $settings['dataset']['validation_ratio'] * 100
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm
                                   focus:border-blue-500
                                   focus:ring-blue-500"
                            required
                        >

                        <p class="mt-2 text-xs leading-5 text-gray-500">
                            Ensemble utilisé pour suivre la généralisation
                            pendant l'entraînement et sélectionner le meilleur modèle.
                        </p>

                    </div>


                    {{-- Test --}}
                    <div>

                        <label
                            for="test_ratio"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Test (%)
                        </label>

                        <input
                            id="test_ratio"
                            name="test_ratio"
                            type="number"
                            min="1"
                            max="98"
                            step="0.01"
                            value="{{ old(
                                'test_ratio',
                                $settings['dataset']['test_ratio'] * 100
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm
                                   focus:border-blue-500
                                   focus:ring-blue-500"
                            required
                        >

                        <p class="mt-2 text-xs leading-5 text-gray-500">
                            Ensemble indépendant réservé à l'évaluation finale
                            du modèle.
                        </p>

                    </div>


                    {{-- Seed --}}
                    <div>

                        <label
                            for="seed"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Seed
                        </label>

                        <input
                            id="seed"
                            name="seed"
                            type="number"
                            min="1"
                            max="999999999"
                            value="{{ old(
                                'seed',
                                $settings['dataset']['seed']
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm
                                   focus:border-blue-500
                                   focus:ring-blue-500"
                            required
                        >

                        <p class="mt-2 text-xs leading-5 text-gray-500">
                            Graine pseudo-aléatoire utilisée pour reproduire
                            exactement le même découpage.
                        </p>

                    </div>

                </div>


                {{-- Contrôle visuel somme --}}

                <div
                    id="ratio-status"
                    class="mt-6 rounded-xl
                           border border-blue-200
                           bg-blue-50 p-4"
                >

                    <div class="flex flex-wrap
                                items-center justify-between gap-3">

                        <div>

                            <p class="text-sm font-semibold text-blue-900">
                                Contrôle de la répartition
                            </p>

                            <p class="mt-1 text-xs text-blue-700">
                                Train + Validation + Test doit être égal à 100 %.
                            </p>

                        </div>


                        <div
                            id="ratio-total"
                            class="text-lg font-bold text-blue-900"
                        >
                            100 %
                        </div>

                    </div>

                </div>

            </section>


            {{-- ========================================================
                 TOKENISATION
            ======================================================== --}}

            <section class="rounded-2xl
                            border border-gray-200
                            bg-white p-6 shadow-sm">

                <div class="mb-6">

                    <h2 class="text-xl font-bold text-gray-900">
                        2. Tokenisation
                    </h2>

                    <p class="mt-2 text-sm text-gray-500">
                        La tokenisation transforme les phrases en unités
                        numériques exploitables par le modèle.
                    </p>

                </div>


                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">


                    <div>

                        <label
                            for="tokenizer_type"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Type de tokenizer
                        </label>

                        <select
                            id="tokenizer_type"
                            name="tokenizer_type"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm
                                   focus:border-blue-500
                                   focus:ring-blue-500"
                        >

                            <option
                                value="sentencepiece"
                                @selected(
                                    old(
                                        'tokenizer_type',
                                        $settings['tokenizer']['type']
                                    ) === 'sentencepiece'
                                )
                            >
                                SentencePiece / BPE
                            </option>

                            <option
                                value="word"
                                @selected(
                                    old(
                                        'tokenizer_type',
                                        $settings['tokenizer']['type']
                                    ) === 'word'
                                )
                            >
                                Word-level
                            </option>

                        </select>

                        <p class="mt-2 text-xs leading-5 text-gray-500">
                            SentencePiece segmente les mots en sous-unités et
                            réduit l'impact des mots rares ou inconnus.
                        </p>

                    </div>


                    <div>

                        <label
                            for="source_vocab_size"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Vocabulaire source
                        </label>

                        <input
                            id="source_vocab_size"
                            name="source_vocab_size"
                            type="number"
                            min="100"
                            max="100000"
                            value="{{ old(
                                'source_vocab_size',
                                $settings['tokenizer']['source_vocab_size']
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm"
                        >

                        <p class="mt-2 text-xs leading-5 text-gray-500">
                            Nombre maximal d'unités SentencePiece pour l'arabe
                            tchadien romanisé.
                        </p>

                    </div>


                    <div>

                        <label
                            for="target_vocab_size"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Vocabulaire cible
                        </label>

                        <input
                            id="target_vocab_size"
                            name="target_vocab_size"
                            type="number"
                            min="100"
                            max="100000"
                            value="{{ old(
                                'target_vocab_size',
                                $settings['tokenizer']['target_vocab_size']
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm"
                        >

                        <p class="mt-2 text-xs leading-5 text-gray-500">
                            Nombre maximal d'unités SentencePiece pour le français.
                        </p>

                    </div>

                </div>

            </section>


            {{-- ========================================================
                 ENTRAÎNEMENT
            ======================================================== --}}

            <section class="rounded-2xl
                            border border-gray-200
                            bg-white p-6 shadow-sm">

                <div class="mb-6">

                    <h2 class="text-xl font-bold text-gray-900">
                        3. Entraînement
                    </h2>

                    <p class="mt-2 text-sm text-gray-500">
                        Hyperparamètres utilisés par défaut lors de la création
                        de nouvelles expériences.
                    </p>

                </div>


                <div class="grid grid-cols-1 gap-6
                            sm:grid-cols-2 lg:grid-cols-4">


                    {{-- Epochs --}}
                    <div>

                        <label
                            for="epochs"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Epochs
                        </label>

                        <input
                            id="epochs"
                            name="epochs"
                            type="number"
                            min="1"
                            max="1000"
                            value="{{ old(
                                'epochs',
                                $settings['training']['epochs']
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm"
                        >

                        <p class="mt-2 text-xs text-gray-500">
                            Nombre de passages complets sur le train.
                        </p>

                    </div>


                    {{-- Batch --}}
                    <div>

                        <label
                            for="batch_size"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Batch size
                        </label>

                        <input
                            id="batch_size"
                            name="batch_size"
                            type="number"
                            min="1"
                            max="4096"
                            value="{{ old(
                                'batch_size',
                                $settings['training']['batch_size']
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm"
                        >

                        <p class="mt-2 text-xs text-gray-500">
                            Nombre d'exemples traités avant une mise à jour.
                        </p>

                    </div>


                    {{-- Learning rate --}}
                    <div>

                        <label
                            for="learning_rate"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Learning rate
                        </label>

                        <input
                            id="learning_rate"
                            name="learning_rate"
                            type="number"
                            min="0.0000001"
                            max="1"
                            step="0.0000001"
                            value="{{ old(
                                'learning_rate',
                                $settings['training']['learning_rate']
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm"
                        >

                        <p class="mt-2 text-xs text-gray-500">
                            Amplitude des mises à jour des poids.
                        </p>

                    </div>


                    {{-- Embedding --}}
                    <div>

                        <label
                            for="embedding_dim"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Embedding dimension
                        </label>

                        <input
                            id="embedding_dim"
                            name="embedding_dim"
                            type="number"
                            min="16"
                            max="8192"
                            value="{{ old(
                                'embedding_dim',
                                $settings['training']['embedding_dim']
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm"
                        >

                        <p class="mt-2 text-xs text-gray-500">
                            Dimension vectorielle représentant chaque token.
                        </p>

                    </div>


                    {{-- Hidden --}}
                    <div>

                        <label
                            for="hidden_dim"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Hidden / FeedForward
                        </label>

                        <input
                            id="hidden_dim"
                            name="hidden_dim"
                            type="number"
                            min="16"
                            max="32768"
                            value="{{ old(
                                'hidden_dim',
                                $settings['training']['hidden_dim']
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm"
                        >

                        <p class="mt-2 text-xs text-gray-500">
                            Taille de la représentation cachée ou du réseau
                            Feed-Forward.
                        </p>

                    </div>


                    {{-- Layers --}}
                    <div>

                        <label
                            for="num_layers"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Nombre de couches
                        </label>

                        <input
                            id="num_layers"
                            name="num_layers"
                            type="number"
                            min="1"
                            max="48"
                            value="{{ old(
                                'num_layers',
                                $settings['training']['num_layers']
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm"
                        >

                    </div>


                    {{-- Heads --}}
                    <div>

                        <label
                            for="num_heads"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Attention heads
                        </label>

                        <input
                            id="num_heads"
                            name="num_heads"
                            type="number"
                            min="1"
                            max="128"
                            value="{{ old(
                                'num_heads',
                                $settings['training']['num_heads']
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm"
                        >

                        <p class="mt-2 text-xs text-gray-500">
                            Nombre de mécanismes d'attention parallèles.
                        </p>

                    </div>


                    {{-- Dropout --}}
                    <div>

                        <label
                            for="dropout"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Dropout
                        </label>

                        <input
                            id="dropout"
                            name="dropout"
                            type="number"
                            min="0"
                            max="0.95"
                            step="0.01"
                            value="{{ old(
                                'dropout',
                                $settings['training']['dropout']
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm"
                        >

                        <p class="mt-2 text-xs text-gray-500">
                            Régularisation visant à réduire le surapprentissage.
                        </p>

                    </div>

                </div>

            </section>


            {{-- ========================================================
                 INFÉRENCE
            ======================================================== --}}

            <section class="rounded-2xl
                            border border-gray-200
                            bg-white p-6 shadow-sm">

                <div class="mb-6">

                    <h2 class="text-xl font-bold text-gray-900">
                        4. Inférence
                    </h2>

                    <p class="mt-2 text-sm text-gray-500">
                        Paramètres utilisés lorsque KÉLOU génère une traduction.
                    </p>

                </div>


                <div class="grid grid-cols-1 gap-6
                            sm:grid-cols-2 lg:grid-cols-5">


                    <div>

                        <label
                            for="decoding"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Décodage
                        </label>

                        <select
                            id="decoding"
                            name="decoding"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm"
                        >

                            <option
                                value="beam"
                                @selected(
                                    old(
                                        'decoding',
                                        $settings['inference']['decoding']
                                    ) === 'beam'
                                )
                            >
                                Beam Search
                            </option>

                            <option
                                value="greedy"
                                @selected(
                                    old(
                                        'decoding',
                                        $settings['inference']['decoding']
                                    ) === 'greedy'
                                )
                            >
                                Greedy
                            </option>

                        </select>

                        <p class="mt-2 text-xs text-gray-500">
                            Beam Search explore plusieurs traductions candidates.
                        </p>

                    </div>


                    <div>

                        <label
                            for="beam_size"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Beam size
                        </label>

                        <input
                            id="beam_size"
                            name="beam_size"
                            type="number"
                            min="1"
                            max="50"
                            value="{{ old(
                                'beam_size',
                                $settings['inference']['beam_size']
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm"
                        >

                    </div>


                    <div>

                        <label
                            for="length_penalty"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Length penalty
                        </label>

                        <input
                            id="length_penalty"
                            name="length_penalty"
                            type="number"
                            min="0"
                            max="10"
                            step="0.1"
                            value="{{ old(
                                'length_penalty',
                                $settings['inference']['length_penalty']
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm"
                        >

                        <p class="mt-2 text-xs text-gray-500">
                            Ajuste la préférence pour les séquences plus courtes
                            ou plus longues.
                        </p>

                    </div>


                    <div>

                        <label
                            for="no_repeat_ngram_size"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            No-repeat n-gram
                        </label>

                        <input
                            id="no_repeat_ngram_size"
                            name="no_repeat_ngram_size"
                            type="number"
                            min="0"
                            max="20"
                            value="{{ old(
                                'no_repeat_ngram_size',
                                $settings['inference']['no_repeat_ngram_size']
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm"
                        >

                        <p class="mt-2 text-xs text-gray-500">
                            Limite les répétitions de groupes de tokens.
                        </p>

                    </div>


                    <div>

                        <label
                            for="max_translation_length"
                            class="block text-sm font-semibold text-gray-700"
                        >
                            Longueur maximale
                        </label>

                        <input
                            id="max_translation_length"
                            name="max_translation_length"
                            type="number"
                            min="1"
                            max="1000"
                            value="{{ old(
                                'max_translation_length',
                                $settings['inference']['max_translation_length']
                            ) }}"
                            class="mt-2 w-full rounded-xl
                                   border-gray-300 shadow-sm"
                        >

                    </div>

                </div>

            </section>


            {{-- ========================================================
                 AVERTISSEMENT REPRODUCTIBILITÉ
            ======================================================== --}}

            <div class="rounded-2xl
                        border border-yellow-200
                        bg-yellow-50 p-5">

                <h3 class="font-semibold text-yellow-900">
                    Reproductibilité scientifique
                </h3>

                <p class="mt-2 text-sm leading-6 text-yellow-800">
                    Ces valeurs représentent les paramètres par défaut des
                    futures opérations KÉLOU. Les datasets déjà générés et les
                    modèles déjà entraînés conservent les valeurs qui étaient
                    utilisées au moment de leur création.
                </p>

            </div>


            {{-- ========================================================
                 BOUTON ENREGISTRER
            ======================================================== --}}

            <div class="flex justify-end">

                <button
                    id="save-settings-button"
                    type="submit"
                    class="rounded-xl bg-blue-600
                           px-7 py-3
                           text-sm font-semibold
                           text-white shadow-sm
                           hover:bg-blue-700
                           disabled:cursor-not-allowed
                           disabled:opacity-50"
                >
                    Enregistrer les paramètres
                </button>

            </div>

        </form>

    </div>


    {{-- ==============================================================
         CONTRÔLE DYNAMIQUE DES RATIOS
    ============================================================== --}}

    <script>
        document.addEventListener(
            'DOMContentLoaded',
            function () {

                const train =
                    document.getElementById('train_ratio');

                const validation =
                    document.getElementById('validation_ratio');

                const test =
                    document.getElementById('test_ratio');

                const totalDisplay =
                    document.getElementById('ratio-total');

                const status =
                    document.getElementById('ratio-status');

                const saveButton =
                    document.getElementById('save-settings-button');


                function updateRatios() {

                    const trainValue =
                        parseFloat(train.value) || 0;

                    const validationValue =
                        parseFloat(validation.value) || 0;

                    const testValue =
                        parseFloat(test.value) || 0;


                    const total =
                        trainValue
                        + validationValue
                        + testValue;


                    totalDisplay.textContent =
                        total.toFixed(2)
                        .replace('.00', '')
                        + ' %';


                    const valid =
                        Math.abs(total - 100)
                        < 0.0001;


                    if (valid) {

                        status.classList.remove(
                            'border-red-200',
                            'bg-red-50'
                        );

                        status.classList.add(
                            'border-green-200',
                            'bg-green-50'
                        );

                        totalDisplay.classList.remove(
                            'text-red-700'
                        );

                        totalDisplay.classList.add(
                            'text-green-700'
                        );

                        saveButton.disabled = false;

                    } else {

                        status.classList.remove(
                            'border-green-200',
                            'bg-green-50'
                        );

                        status.classList.add(
                            'border-red-200',
                            'bg-red-50'
                        );

                        totalDisplay.classList.remove(
                            'text-green-700'
                        );

                        totalDisplay.classList.add(
                            'text-red-700'
                        );

                        saveButton.disabled = true;
                    }
                }


                train.addEventListener(
                    'input',
                    updateRatios
                );

                validation.addEventListener(
                    'input',
                    updateRatios
                );

                test.addEventListener(
                    'input',
                    updateRatios
                );


                updateRatios();
            }
        );
    </script>

</x-app-layout>