<x-app-layout>

    <div class="mx-auto max-w-6xl">

        {{-- ============================================================
             EN-TÊTE
        ============================================================ --}}

        <div class="mb-8">

            <div class="flex flex-col gap-4
                        sm:flex-row sm:items-center
                        sm:justify-between">

                <div>

                    <h1 class="text-3xl font-bold text-gray-900">
                        Traduction KÉLOU
                    </h1>

                    <p class="mt-2 text-gray-500">
                        Traduction de l'arabe tchadien romanisé
                        vers le français.
                    </p>

                </div>


                <a
                    href="{{ route('translate.history') }}"
                    class="inline-flex items-center justify-center
                           rounded-xl border border-gray-300
                           bg-white px-4 py-2.5
                           text-sm font-semibold text-gray-700
                           shadow-sm hover:bg-gray-50"
                >
                    Historique des traductions
                </a>

            </div>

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


        @if(isset($error))

            <div class="mb-6 rounded-xl
                        border border-red-200
                        bg-red-50 p-4
                        text-red-700">

                <div class="font-semibold">
                    Erreur lors de la traduction
                </div>

                <div class="mt-1 text-sm">
                    {{ $error }}
                </div>

            </div>

        @endif


        {{-- ============================================================
             FORMULAIRE DE TRADUCTION
        ============================================================ --}}

        <div class="rounded-2xl
                    border border-gray-200
                    bg-white p-6 shadow-sm">

            <form
                id="translation-form"
                method="POST"
                action="{{ route('translate.store') }}"
            >

                @csrf


                {{-- Texte source --}}

                <div>

                    <label
                        for="text"
                        class="block text-sm font-semibold text-gray-700"
                    >
                        Texte source
                    </label>

                    <p class="mt-1 text-xs text-gray-500">
                        Saisissez une phrase en arabe tchadien romanisé.
                    </p>

                    <textarea
                        id="text"
                        name="text"
                        rows="6"
                        required
                        maxlength="2000"
                        class="mt-3 w-full rounded-xl
                               border-gray-300 shadow-sm
                               focus:border-blue-500
                               focus:ring-blue-500"
                        placeholder="Exemple : ana daayir shahadat sukun"
                    >{{ old('text', $sourceText ?? '') }}</textarea>


                    @error('text')

                        <p class="mt-2 text-sm text-red-600">
                            {{ $message }}
                        </p>

                    @enderror

                </div>


                {{-- ====================================================
                     PARAMÈTRES D'INFÉRENCE
                ==================================================== --}}

                <div class="mt-6 border-t border-gray-100 pt-6">

                    <h2 class="text-sm font-bold text-gray-900">
                        Paramètres d'inférence
                    </h2>

                    <p class="mt-1 text-xs text-gray-500">
                        Beam Search est recommandé pour obtenir
                        les meilleures traductions.
                    </p>


                    <div class="mt-5 grid grid-cols-1
                                gap-5 md:grid-cols-2">

                        {{-- Décodage --}}

                        <div>

                            <label
                                for="decoding"
                                class="block text-sm font-semibold text-gray-700"
                            >
                                Stratégie de décodage
                            </label>

                            <select
                                id="decoding"
                                name="decoding"
                                class="mt-2 w-full rounded-xl
                                       border-gray-300 shadow-sm
                                       focus:border-blue-500
                                       focus:ring-blue-500"
                            >

                                <option
                                    value="beam"
                                    @selected(
                                        old(
                                            'decoding',
                                            $selectedDecoding ?? 'beam'
                                        ) === 'beam'
                                    )
                                >
                                    Beam Search — recommandé
                                </option>

                                <option
                                    value="greedy"
                                    @selected(
                                        old(
                                            'decoding',
                                            $selectedDecoding ?? 'beam'
                                        ) === 'greedy'
                                    )
                                >
                                    Greedy
                                </option>

                            </select>


                            @error('decoding')

                                <p class="mt-2 text-sm text-red-600">
                                    {{ $message }}
                                </p>

                            @enderror

                        </div>


                        {{-- Beam size --}}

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
                                max="20"
                                value="{{ old(
                                    'beam_size',
                                    $beamSize ?? 5
                                ) }}"
                                class="mt-2 w-full rounded-xl
                                       border-gray-300 shadow-sm
                                       focus:border-blue-500
                                       focus:ring-blue-500"
                            >

                            <p class="mt-1 text-xs text-gray-400">
                                Valeur recommandée : 5
                            </p>

                        </div>


                        {{-- Length penalty --}}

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
                                max="5"
                                step="0.1"
                                value="{{ old(
                                    'length_penalty',
                                    $lengthPenalty ?? 0.8
                                ) }}"
                                class="mt-2 w-full rounded-xl
                                       border-gray-300 shadow-sm"
                            >

                            <p class="mt-1 text-xs text-gray-400">
                                Valeur recommandée : 0.8
                            </p>

                        </div>


                        {{-- No repeat --}}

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
                                max="10"
                                value="{{ old(
                                    'no_repeat_ngram_size',
                                    $noRepeatNgramSize ?? 3
                                ) }}"
                                class="mt-2 w-full rounded-xl
                                       border-gray-300 shadow-sm"
                            >

                            <p class="mt-1 text-xs text-gray-400">
                                Valeur recommandée : 3
                            </p>

                        </div>

                    </div>

                </div>


                {{-- ====================================================
                     BOUTON TRADUCTION
                ==================================================== --}}

                <div class="mt-7">

                    <button
                        id="translate-button"
                        type="submit"
                        class="inline-flex items-center justify-center
                               rounded-xl bg-blue-600
                               px-7 py-3
                               text-sm font-semibold
                               text-white shadow-sm
                               transition
                               hover:bg-blue-700
                               disabled:cursor-not-allowed
                               disabled:opacity-60"
                    >

                        <span id="translate-button-text">
                            Traduire
                        </span>

                        <span
                            id="translate-spinner"
                            class="ml-3 hidden animate-pulse"
                        >
                            ⏳
                        </span>

                    </button>


                    <p
                        id="translation-wait-message"
                        class="mt-3 hidden text-sm text-gray-500"
                    >
                        KÉLOU analyse l'entrée et sélectionne
                        automatiquement le moteur approprié.
                        L'inférence Transformer peut prendre
                        quelques secondes sur CPU.
                    </p>

                </div>

            </form>

        </div>


        {{-- ============================================================
             RÉSULTAT
        ============================================================ --}}

        @if(isset($result))

            @php

                $engine =
                    $result['engine']
                    ?? null;

                $isLexicon =
                    $engine === 'lexicon';

                $isTransformer =
                    $engine === 'transformer';

                $engineLabel =
                    $result['engine_label']
                    ?? (
                        $isLexicon
                            ? 'Lexique KÉLOU haute confiance'
                            : (
                                $isTransformer
                                    ? 'Transformer KÉLOU'
                                    : 'KÉLOU'
                            )
                    );

                $displayModelName =
                    $result['model_name']
                    ?? $result['active_model_name']
                    ?? '—';

                $displayModelId =
                    $result['model_id']
                    ?? $result['active_model_id']
                    ?? null;

            @endphp


            {{-- ========================================================
                 TRADUCTION FRANÇAISE
            ======================================================== --}}

            <div class="mt-8 rounded-2xl
                        border border-green-200
                        bg-green-50 p-6">

                <div class="flex flex-col gap-3
                            sm:flex-row sm:items-center
                            sm:justify-between">

                    <h2 class="text-lg font-bold text-green-900">
                        Traduction française
                    </h2>


                    @if($isLexicon)

                        <span class="inline-flex w-fit items-center
                                     rounded-full
                                     bg-emerald-100
                                     px-3 py-1
                                     text-xs font-semibold
                                     text-emerald-800">

                            Lexique KÉLOU

                        </span>

                    @elseif($isTransformer)

                        <span class="inline-flex w-fit items-center
                                     rounded-full
                                     bg-blue-100
                                     px-3 py-1
                                     text-xs font-semibold
                                     text-blue-800">

                            Transformer

                            @if($displayModelId)

                                {{ $displayModelId }}

                            @endif

                        </span>

                    @else

                        <span class="inline-flex w-fit items-center
                                     rounded-full
                                     bg-gray-100
                                     px-3 py-1
                                     text-xs font-semibold
                                     text-gray-700">

                            KÉLOU

                        </span>

                    @endif

                </div>


                <p class="mt-4 text-xl leading-8 text-green-900">
                    {{ $result['translation'] ?? '—' }}
                </p>


                <div class="mt-4 border-t
                            border-green-200 pt-3">

                    <p class="text-xs text-green-700">

                        @if($isLexicon)

                            Traduction fournie directement par
                            le lexique KÉLOU haute confiance.

                        @elseif($isTransformer)

                            Traduction générée par le modèle
                            Transformer KÉLOU.

                        @else

                            Traduction générée par KÉLOU.

                        @endif

                    </p>

                </div>

            </div>


            {{-- ========================================================
                 INFORMATIONS D'INFÉRENCE
            ======================================================== --}}

            <div class="mt-6 rounded-2xl
                        border border-gray-200
                        bg-white p-6 shadow-sm">

                <div class="flex flex-col gap-2
                            sm:flex-row sm:items-center
                            sm:justify-between">

                    <h3 class="font-bold text-gray-900">
                        Informations d'inférence
                    </h3>


                    <span class="inline-flex w-fit items-center
                                 rounded-full
                                 bg-gray-100
                                 px-3 py-1
                                 text-xs font-semibold
                                 text-gray-600">

                        {{ $engineLabel }}

                    </span>

                </div>


                <div class="mt-5 grid grid-cols-1
                            gap-5 sm:grid-cols-2
                            lg:grid-cols-4">


                    {{-- Moteur --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Moteur
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Lexique haute confiance

                            @elseif($isTransformer)

                                Transformer

                            @else

                                —

                            @endif

                        </p>

                    </div>


                    {{-- Modèle --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Modèle
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Non applicable

                            @else

                                {{ $displayModelName }}

                            @endif

                        </p>

                    </div>


                    {{-- ID modèle --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            ID modèle
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Non applicable

                            @else

                                {{ $displayModelId ?? '—' }}

                            @endif

                        </p>

                    </div>


                    {{-- Architecture --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Architecture
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Hybride — Lexique

                            @else

                                {{
                                    ucfirst(
                                        $result['architecture']
                                        ?? 'transformer'
                                    )
                                }}

                            @endif

                        </p>

                    </div>


                    {{-- Tokenizer --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Tokenizer
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Lexique

                            @else

                                {{
                                    ucfirst(
                                        $result['tokenizer']
                                        ?? 'sentencepiece'
                                    )
                                }}

                            @endif

                        </p>

                    </div>


                    {{-- Décodage --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Décodage
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Non applicable

                            @else

                                {{
                                    strtoupper(
                                        $result['decoding']
                                        ?? '—'
                                    )
                                }}

                            @endif

                        </p>

                    </div>


                    {{-- Beam size --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Beam size
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Non applicable

                            @elseif(
                                ($result['decoding'] ?? null)
                                === 'beam'
                            )

                                {{ $result['beam_size'] ?? '—' }}

                            @else

                                Non applicable

                            @endif

                        </p>

                    </div>


                    {{-- Length penalty --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Length penalty
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Non applicable

                            @else

                                {{
                                    $result['length_penalty']
                                    ?? '—'
                                }}

                            @endif

                        </p>

                    </div>


                    {{-- No-repeat n-gram --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            No-repeat n-gram
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Non applicable

                            @else

                                {{
                                    $result[
                                        'no_repeat_ngram_size'
                                    ]
                                    ?? '—'
                                }}

                            @endif

                        </p>

                    </div>


                    {{-- Longueur maximale --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Longueur maximale
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Non applicable

                            @else

                                {{
                                    $result[
                                        'max_translation_length'
                                    ]
                                    ?? '—'
                                }}

                            @endif

                        </p>

                    </div>


                    {{-- Tokens générés --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Tokens générés
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Non applicable

                            @else

                                {{
                                    $result[
                                        'generated_token_count'
                                    ]
                                    ?? '—'
                                }}

                            @endif

                        </p>

                    </div>


                    {{-- Tokens inconnus --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Tokens inconnus
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Non applicable

                            @else

                                {{
                                    $result[
                                        'unknown_token_count'
                                    ]
                                    ?? 0
                                }}

                            @endif

                        </p>

                    </div>


                    {{-- Epoch --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Epoch
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Non applicable

                            @else

                                {{
                                    $result[
                                        'checkpoint_epoch'
                                    ]
                                    ?? '—'
                                }}

                            @endif

                        </p>

                    </div>


                    {{-- Validation loss --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Validation loss
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Non applicable

                            @elseif(
                                isset(
                                    $result[
                                        'checkpoint_validation_loss'
                                    ]
                                )
                            )

                                {{
                                    number_format(
                                        (float)
                                        $result[
                                            'checkpoint_validation_loss'
                                        ],
                                        4,
                                        ',',
                                        ' '
                                    )
                                }}

                            @else

                                —

                            @endif

                        </p>

                    </div>


                    {{-- Vocabulaire source --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Vocabulaire source
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Non applicable

                            @else

                                {{
                                    $result[
                                        'source_vocab_size'
                                    ]
                                    ?? '—'
                                }}

                            @endif

                        </p>

                    </div>


                    {{-- Vocabulaire cible --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Vocabulaire cible
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Non applicable

                            @else

                                {{
                                    $result[
                                        'target_vocab_size'
                                    ]
                                    ?? '—'
                                }}

                            @endif

                        </p>

                    </div>


                    {{-- Device --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Device
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if($isLexicon)

                                Non applicable

                            @else

                                {{
                                    strtoupper(
                                        $result['device']
                                        ?? '—'
                                    )
                                }}

                            @endif

                        </p>

                    </div>


                    {{-- Durée --}}

                    <div>

                        <p class="text-xs uppercase text-gray-400">
                            Durée
                        </p>

                        <p class="mt-1 font-semibold text-gray-900">

                            @if(
                                isset(
                                    $result[
                                        'inference_duration_seconds'
                                    ]
                                )
                            )

                                {{
                                    number_format(
                                        (float)
                                        $result[
                                            'inference_duration_seconds'
                                        ],
                                        3,
                                        ',',
                                        ' '
                                    )
                                }} s

                            @elseif($isLexicon)

                                Instantanée

                            @else

                                —

                            @endif

                        </p>

                    </div>

                </div>


                {{-- ====================================================
                     SEGMENTATION SENTENCEPIECE
                ==================================================== --}}

                @if(
                    $isTransformer
                    && ! empty(
                        $result['source_pieces']
                    )
                )

                    <div class="mt-6 border-t
                                border-gray-100 pt-5">

                        <p class="text-xs font-semibold
                                  uppercase tracking-wide
                                  text-gray-400">
                            Segmentation SentencePiece
                        </p>

                        <div class="mt-3 flex flex-wrap gap-2">

                            @foreach(
                                $result['source_pieces']
                                as $piece
                            )

                                <span class="rounded-lg
                                             bg-gray-100
                                             px-2.5 py-1
                                             font-mono text-xs
                                             text-gray-700">

                                    {{ $piece }}

                                </span>

                            @endforeach

                        </div>

                    </div>

                @endif


                {{-- ====================================================
                     INFORMATION LEXIQUE
                ==================================================== --}}

                @if($isLexicon)

                    <div class="mt-6 rounded-xl
                                border border-emerald-200
                                bg-emerald-50 p-4">

                        <p class="text-sm font-semibold
                                  text-emerald-900">
                            Traduction lexicale directe
                        </p>

                        <p class="mt-1 text-sm text-emerald-700">
                            Le mot source existe dans le
                            lexique KÉLOU haute confiance.
                            Le Transformer n'a donc pas été exécuté.
                        </p>

                    </div>

                @endif


                {{-- ====================================================
                     INFORMATION TRANSFORMER
                ==================================================== --}}

                @if($isTransformer)

                    <div class="mt-6 rounded-xl
                                border border-blue-200
                                bg-blue-50 p-4">

                        <p class="text-sm font-semibold
                                  text-blue-900">
                            Traduction neuronale
                        </p>

                        <p class="mt-1 text-sm text-blue-700">

                            Cette entrée a été traduite par

                            <strong>
                                {{ $displayModelName }}
                            </strong>

                            @if($displayModelId)

                                (modèle {{ $displayModelId }}).

                            @endif

                        </p>

                    </div>

                @endif

            </div>


            {{-- ========================================================
                 FEEDBACK UTILISATEUR
            ======================================================== --}}

            @if(isset($translationHistory))

                <div class="mt-6 rounded-2xl
                            border border-gray-200
                            bg-white p-6 shadow-sm">

                    <h3 class="text-lg font-bold text-gray-900">
                        Évaluer cette traduction
                    </h3>

                    <p class="mt-1 text-sm text-gray-500">
                        Votre retour pourra servir à identifier
                        les traductions à corriger.
                    </p>


                    <form
                        method="POST"
                        action="{{ route(
                            'translate.feedback',
                            $translationHistory
                        ) }}"
                        class="mt-6 space-y-6"
                    >

                        @csrf


                        <div>

                            <p class="mb-3 text-sm
                                      font-semibold text-gray-700">
                                Cette traduction est-elle correcte ?
                            </p>


                            <div class="flex flex-wrap gap-4">

                                <label
                                    class="flex cursor-pointer
                                           items-center gap-2
                                           rounded-xl
                                           border border-green-200
                                           bg-green-50
                                           px-4 py-3
                                           text-sm font-semibold
                                           text-green-700"
                                >

                                    <input
                                        type="radio"
                                        name="rating"
                                        value="positive"
                                        required
                                    >

                                    👍 Correcte

                                </label>


                                <label
                                    class="flex cursor-pointer
                                           items-center gap-2
                                           rounded-xl
                                           border border-red-200
                                           bg-red-50
                                           px-4 py-3
                                           text-sm font-semibold
                                           text-red-700"
                                >

                                    <input
                                        type="radio"
                                        name="rating"
                                        value="negative"
                                        required
                                    >

                                    👎 Incorrecte

                                </label>

                            </div>

                        </div>


                        <div>

                            <label
                                for="suggested_translation"
                                class="block text-sm font-semibold
                                       text-gray-700"
                            >
                                Traduction correcte proposée
                            </label>

                            <textarea
                                id="suggested_translation"
                                name="suggested_translation"
                                rows="3"
                                maxlength="2000"
                                class="mt-2 w-full rounded-xl
                                       border-gray-300 shadow-sm"
                                placeholder="Proposez une meilleure traduction si nécessaire."
                            >{{ old('suggested_translation') }}</textarea>

                        </div>


                        <div>

                            <label
                                for="feedback"
                                class="block text-sm font-semibold
                                       text-gray-700"
                            >
                                Commentaire
                            </label>

                            <textarea
                                id="feedback"
                                name="feedback"
                                rows="3"
                                maxlength="2000"
                                class="mt-2 w-full rounded-xl
                                       border-gray-300 shadow-sm"
                                placeholder="Précisez éventuellement le problème observé..."
                            >{{ old('feedback') }}</textarea>

                        </div>


                        <button
                            type="submit"
                            class="rounded-xl bg-gray-900
                                   px-6 py-3
                                   text-sm font-semibold
                                   text-white shadow-sm
                                   hover:bg-gray-700"
                        >
                            Enregistrer mon évaluation
                        </button>

                    </form>

                </div>

            @endif

        @endif


        {{-- ============================================================
             TRADUCTIONS RÉCENTES
        ============================================================ --}}

        @if(
            isset($recentTranslations)
            && $recentTranslations->isNotEmpty()
        )

            <div class="mt-10 rounded-2xl
                        border border-gray-200
                        bg-white p-6 shadow-sm">

                <div class="flex flex-col gap-3
                            sm:flex-row sm:items-center
                            sm:justify-between">

                    <div>

                        <h2 class="text-lg font-bold text-gray-900">
                            Traductions récentes
                        </h2>

                        <p class="mt-1 text-sm text-gray-500">
                            Vos dix dernières traductions KÉLOU.
                        </p>

                    </div>


                    <a
                        href="{{ route('translate.history') }}"
                        class="text-sm font-semibold
                               text-blue-600 hover:text-blue-800"
                    >
                        Voir tout l'historique →
                    </a>

                </div>


                <div class="mt-6 space-y-4">

                    @foreach(
                        $recentTranslations
                        as $translation
                    )

                        @php

                            $recentIsLexicon =
                                $translation->architecture
                                === 'hybrid_lexicon';

                        @endphp


                        <div class="rounded-xl
                                    border border-gray-100
                                    bg-gray-50 p-4">

                            <div class="grid gap-4 md:grid-cols-2">

                                <div>

                                    <p class="text-xs font-semibold
                                              uppercase tracking-wide
                                              text-gray-400">
                                        Source
                                    </p>

                                    <p class="mt-1 text-sm text-gray-700">
                                        {{ $translation->source_text }}
                                    </p>

                                </div>


                                <div>

                                    <p class="text-xs font-semibold
                                              uppercase tracking-wide
                                              text-gray-400">
                                        Traduction
                                    </p>

                                    <p class="mt-1 font-semibold
                                              text-gray-900">
                                        {{ $translation->translated_text }}
                                    </p>

                                </div>

                            </div>


                            <div class="mt-4 flex flex-wrap
                                        items-center gap-3
                                        border-t border-gray-200
                                        pt-3 text-xs text-gray-500">


                                {{-- Moteur --}}

                                @if($recentIsLexicon)

                                    <span class="rounded-full
                                                 bg-emerald-100
                                                 px-2.5 py-1
                                                 font-semibold
                                                 text-emerald-700">

                                        Lexique

                                    </span>

                                @else

                                    <span class="rounded-full
                                                 bg-blue-100
                                                 px-2.5 py-1
                                                 font-semibold
                                                 text-blue-700">

                                        Transformer

                                    </span>

                                @endif


                                {{-- Décodage --}}

                                @if(! $recentIsLexicon)

                                    <span class="rounded-full
                                                 bg-white px-2.5 py-1
                                                 shadow-sm">

                                        {{
                                            strtoupper(
                                                $translation->decoding
                                                ?? '—'
                                            )
                                        }}

                                    </span>

                                @endif


                                {{-- Tokenizer --}}

                                <span class="rounded-full
                                             bg-white px-2.5 py-1
                                             shadow-sm">

                                    {{
                                        $translation->tokenizer
                                        ?? '—'
                                    }}

                                </span>


                                {{-- Modèle --}}

                                @if(
                                    ! $recentIsLexicon
                                    && $translation->translationModel
                                )

                                    <span>
                                        {{
                                            $translation
                                                ->translationModel
                                                ->name
                                        }}
                                    </span>

                                @endif


                                {{-- Rating --}}

                                @if(
                                    $translation->rating
                                    === 'positive'
                                )

                                    <span class="font-semibold
                                                 text-green-600">
                                        👍 Correcte
                                    </span>

                                @elseif(
                                    $translation->rating
                                    === 'negative'
                                )

                                    <span class="font-semibold
                                                 text-red-600">
                                        👎 Incorrecte
                                    </span>

                                @endif


                                <span class="sm:ml-auto">

                                    {{
                                        $translation
                                            ->created_at
                                            ?->diffForHumans()
                                    }}

                                </span>

                            </div>

                        </div>

                    @endforeach

                </div>

            </div>

        @endif


        {{-- ============================================================
             INFORMATION
        ============================================================ --}}

        <div class="mt-8 mb-10 rounded-xl
                    border border-blue-100
                    bg-blue-50 p-4">

            <p class="text-sm text-blue-800">

                <span class="font-semibold">
                    KÉLOU
                </span>

                utilise une architecture hybride :
                les mots couverts par le lexique haute confiance
                sont traduits directement, tandis que les autres
                entrées sont transmises au modèle Transformer
                actuellement actif.

            </p>

        </div>

    </div>


    {{-- ==============================================================
         JS : ÉTAT DE CHARGEMENT
    ============================================================== --}}

    <script>

        document.addEventListener(
            'DOMContentLoaded',
            function () {

                const form =
                    document.getElementById(
                        'translation-form'
                    );

                const button =
                    document.getElementById(
                        'translate-button'
                    );

                const buttonText =
                    document.getElementById(
                        'translate-button-text'
                    );

                const spinner =
                    document.getElementById(
                        'translate-spinner'
                    );

                const waitMessage =
                    document.getElementById(
                        'translation-wait-message'
                    );


                if (
                    ! form
                    || ! button
                ) {
                    return;
                }


                form.addEventListener(
                    'submit',
                    function () {

                        button.disabled = true;

                        if (buttonText) {

                            buttonText.textContent =
                                'Traduction en cours...';
                        }


                        if (spinner) {

                            spinner.classList.remove(
                                'hidden'
                            );
                        }


                        if (waitMessage) {

                            waitMessage.classList.remove(
                                'hidden'
                            );
                        }
                    }
                );
            }
        );

    </script>

</x-app-layout>