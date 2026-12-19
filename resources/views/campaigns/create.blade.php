<x-app-layout>

    <div class="mx-auto max-w-6xl">

        {{-- =========================================================
             EN-TÊTE
        ========================================================== --}}
        <div class="mb-8 flex flex-col gap-4
                    md:flex-row md:items-center
                    md:justify-between">

            <div>

                <h1 class="text-3xl font-bold text-gray-900">
                    Nouvelle campagne expérimentale
                </h1>

                <p class="mt-2 text-gray-500">
                    Générer automatiquement plusieurs expériences
                    KÉLOU sous des conditions expérimentales communes.
                </p>

            </div>

            <a
                href="{{ route('campaigns.index') }}"
                class="rounded-xl border border-gray-300
                       bg-white px-5 py-3
                       text-sm font-semibold text-gray-700
                       hover:bg-gray-50"
            >
                Retour
            </a>

        </div>


        {{-- =========================================================
             ERREURS
        ========================================================== --}}
        @if($errors->any())

            <div class="mb-6 rounded-xl
                        border border-red-200
                        bg-red-50 p-5">

                <p class="font-semibold text-red-700">
                    Certaines informations doivent être corrigées.
                </p>

                <ul class="mt-3 list-disc pl-5
                           text-sm text-red-600">

                    @foreach($errors->all() as $error)

                        <li>
                            {{ $error }}
                        </li>

                    @endforeach

                </ul>

            </div>

        @endif


        @if(session('error'))

            <div class="mb-6 rounded-xl
                        border border-red-200
                        bg-red-50 p-5
                        text-red-700">

                {{ session('error') }}

            </div>

        @endif


        {{-- =========================================================
             FORMULAIRE
        ========================================================== --}}
        <form
            method="POST"
            action="{{ route('campaigns.store') }}"
            class="rounded-2xl
                   border border-gray-200
                   bg-white p-8 shadow-sm"
        >

            @csrf


            {{-- =====================================================
                 INFORMATIONS GÉNÉRALES
            ====================================================== --}}
            <div>

                <h2 class="text-lg font-bold text-gray-900">
                    Informations générales
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Identifiez la campagne et le dataset de référence.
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
                        Nom de la campagne *
                    </label>

                    <input
                        id="name"
                        name="name"
                        type="text"
                        required
                        value="{{ old(
                            'name',
                            'KÉLOU Comparative Campaign'
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                    >

                </div>


                {{-- Dataset --}}
                <div>

                    <label
                        for="dataset_version_id"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Dataset *
                    </label>

                    <select
                        id="dataset_version_id"
                        name="dataset_version_id"
                        required
                        class="mt-2 w-full rounded-xl
                               border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                    >

                        <option value="">
                            Sélectionner un dataset
                        </option>

                        @foreach($datasetVersions as $dataset)

                            <option
                                value="{{ $dataset->id }}"
                                @selected(
                                    old(
                                        'dataset_version_id'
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

                </div>

            </div>


            {{-- =====================================================
                 PROTOCOLE COMMUN
            ====================================================== --}}
            <div class="mt-8">

                <h2 class="text-lg font-bold text-gray-900">
                    Protocole expérimental commun
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Ces paramètres seront appliqués aux différentes
                    architectures afin de rendre la comparaison
                    aussi homogène que possible.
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
                        Epochs *
                    </label>

                    <input
                        id="epochs"
                        name="epochs"
                        type="number"
                        required
                        min="1"
                        value="{{ old(
                            'epochs',
                            $defaults['training']['epochs']
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300"
                    >

                </div>


                {{-- Batch size --}}
                <div>

                    <label
                        for="batch_size"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Batch size *
                    </label>

                    <input
                        id="batch_size"
                        name="batch_size"
                        type="number"
                        required
                        min="1"
                        value="{{ old(
                            'batch_size',
                            $defaults['training']['batch_size']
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
                        Learning rate *
                    </label>

                    <input
                        id="learning_rate"
                        name="learning_rate"
                        type="number"
                        step="0.000001"
                        required
                        min="0.000001"
                        value="{{ old(
                            'learning_rate',
                            $defaults['training']['learning_rate']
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
                        Seed *
                    </label>

                    <input
                        id="seed"
                        name="seed"
                        type="number"
                        required
                        min="0"
                        value="{{ old(
                            'seed',
                            $defaults['dataset']['seed']
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300"
                    >

                </div>

            </div>


            {{-- =====================================================
                 PARAMÈTRES ARCHITECTURAUX
            ====================================================== --}}
            <div class="mt-8">

                <h2 class="text-lg font-bold text-gray-900">
                    Paramètres architecturaux
                </h2>

                <p class="mt-1 text-sm text-gray-500">
                    Paramètres utilisés pour initialiser les modèles.
                </p>

            </div>


            <div class="mt-5 grid grid-cols-1
                        gap-6 sm:grid-cols-2
                        xl:grid-cols-5">

                {{-- Embedding --}}
                <div>

                    <label
                        for="embedding_dim"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Embedding dim. *
                    </label>

                    <input
                        id="embedding_dim"
                        name="embedding_dim"
                        type="number"
                        required
                        min="1"
                        value="{{ old(
                            'embedding_dim',
                            $defaults['training']['embedding_dim']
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
                        Hidden dim. *
                    </label>

                    <input
                        id="hidden_dim"
                        name="hidden_dim"
                        type="number"
                        required
                        min="1"
                        value="{{ old(
                            'hidden_dim',
                            $defaults['training']['hidden_dim']
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300"
                    >

                    <p class="mt-2 text-xs text-gray-500">
                        LSTM / Attention.
                    </p>

                </div>


                {{-- Layers --}}
                <div>

                    <label
                        for="num_layers"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Couches *
                    </label>

                    <input
                        id="num_layers"
                        name="num_layers"
                        type="number"
                        required
                        min="1"
                        value="{{ old(
                            'num_layers',
                            $defaults['training']['num_layers']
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
                        Têtes attention *
                    </label>

                    <input
                        id="num_heads"
                        name="num_heads"
                        type="number"
                        required
                        min="1"
                        value="{{ old(
                            'num_heads',
                            $defaults['training']['num_heads']
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300"
                    >

                    <p class="mt-2 text-xs text-gray-500">
                        Utilisé par Transformer.
                    </p>

                </div>


                {{-- Dropout --}}
                <div>

                    <label
                        for="dropout"
                        class="text-sm font-semibold
                               text-gray-700"
                    >
                        Dropout *
                    </label>

                    <input
                        id="dropout"
                        name="dropout"
                        type="number"
                        required
                        min="0"
                        max="1"
                        step="0.01"
                        value="{{ old(
                            'dropout',
                            $defaults['training']['dropout']
                        ) }}"
                        class="mt-2 w-full rounded-xl
                               border-gray-300"
                    >

                </div>

            </div>


            {{-- =====================================================
                 ARCHITECTURES GÉNÉRÉES
            ====================================================== --}}
            <div class="mt-8 rounded-2xl
                        border border-blue-200
                        bg-blue-50 p-6">

                <h2 class="font-bold text-blue-900">
                    Expériences générées automatiquement
                </h2>

                <p class="mt-2 text-sm
                          leading-6 text-blue-700">
                    La création de cette campagne générera
                    trois expériences distinctes dans KÉLOU.
                </p>


                <div class="mt-5 grid grid-cols-1
                            gap-4 md:grid-cols-3">

                    <div class="rounded-xl
                                border border-blue-100
                                bg-white p-4">

                        <p class="font-semibold text-gray-900">
                            Seq2Seq LSTM
                        </p>

                        <p class="mt-2 text-xs text-gray-500">
                            Architecture récurrente de référence.
                        </p>

                    </div>


                    <div class="rounded-xl
                                border border-blue-100
                                bg-white p-4">

                        <p class="font-semibold text-gray-900">
                            Seq2Seq + Attention
                        </p>

                        <p class="mt-2 text-xs text-gray-500">
                            LSTM enrichi d’un mécanisme d’attention.
                        </p>

                    </div>


                    <div class="rounded-xl
                                border border-blue-100
                                bg-white p-4">

                        <p class="font-semibold text-gray-900">
                            Transformer
                        </p>

                        <p class="mt-2 text-xs text-gray-500">
                            Architecture basée sur la self-attention.
                        </p>

                    </div>

                </div>

            </div>


            {{-- =====================================================
                 NOTE SCIENTIFIQUE
            ====================================================== --}}
            <div class="mt-6 rounded-xl
                        border border-yellow-200
                        bg-yellow-50 p-5">

                <p class="font-semibold text-yellow-800">
                    Remarque scientifique
                </p>

                <p class="mt-2 text-sm
                          leading-6 text-yellow-700">
                    Les architectures ne possèdent pas exactement
                    les mêmes composants internes. Certains paramètres,
                    comme le nombre de têtes d’attention ou la dimension
                    feed-forward du Transformer, restent donc spécifiques
                    à l’architecture concernée.
                </p>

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
                    placeholder="Objectif scientifique de la campagne..."
                >{{ old('description') }}</textarea>

            </div>


            {{-- =====================================================
                 ACTIONS
            ====================================================== --}}
            <div class="mt-8 flex flex-col-reverse
                        gap-3 sm:flex-row
                        sm:justify-end">

                <a
                    href="{{ route('campaigns.index') }}"
                    class="rounded-xl border border-gray-300
                           px-5 py-3 text-center
                           text-sm font-semibold text-gray-700
                           hover:bg-gray-50"
                >
                    Annuler
                </a>


                <button
                    type="submit"
                    class="rounded-xl bg-blue-600
                           px-6 py-3 text-sm font-semibold
                           text-white hover:bg-blue-700"
                >
                    Créer la campagne
                </button>

            </div>

        </form>

    </div>

</x-app-layout>