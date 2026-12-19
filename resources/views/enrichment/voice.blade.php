<x-app-layout>

    <div class="mx-auto max-w-6xl">

        {{-- =========================================================
             EN-TÊTE
        ========================================================== --}}
        <div class="mb-8">

            <h1 class="text-3xl font-bold text-gray-900">
                Collecte vocale du corpus
            </h1>

            <p class="mt-2 text-gray-500">
                Enregistrez une phrase en arabe tchadien romanisé
                et sa traduction française, puis vérifiez les
                transcriptions avant leur ajout au corpus KÉLOU.
            </p>

        </div>


        {{-- =========================================================
             MESSAGES
        ========================================================== --}}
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


        {{-- =========================================================
             FORMULAIRE
        ========================================================== --}}
        <form
            method="POST"
            action="{{ route('enrichment.voice.store') }}"
            class="rounded-2xl border border-gray-200
                   bg-white p-8 shadow-sm"
        >

            @csrf


            {{-- =====================================================
                 SOURCE + LOT
            ====================================================== --}}
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                {{-- Source --}}
                <div>

                    <label
                        for="corpus_source_id"
                        class="text-sm font-semibold text-gray-700"
                    >
                        Source documentaire *
                    </label>

                    <select
                        id="corpus_source_id"
                        name="corpus_source_id"
                        required
                        class="mt-2 w-full rounded-xl border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                    >

                        <option value="">
                            Sélectionner une source
                        </option>

                        @foreach($sources as $source)

                            <option
                                value="{{ $source->id }}"
                                @selected(
                                    old('corpus_source_id')
                                    == $source->id
                                )
                            >
                                {{ $source->name }}
                            </option>

                        @endforeach

                    </select>

                </div>


                {{-- Lot --}}
                <div>

                    <label
                        for="batch_name"
                        class="text-sm font-semibold text-gray-700"
                    >
                        Nom du lot *
                    </label>

                    <input
                        id="batch_name"
                        type="text"
                        name="batch_name"
                        required
                        value="{{ old(
                            'batch_name',
                            'Collecte vocale '
                            . now()->format('d-m-Y H:i')
                        ) }}"
                        class="mt-2 w-full rounded-xl border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                    >

                </div>

            </div>


            {{-- =====================================================
                 BLOCS VOCAUX
            ====================================================== --}}
            <div class="mt-8 grid grid-cols-1 gap-8 xl:grid-cols-2">

                {{-- =================================================
                     ARABE TCHADIEN
                ================================================== --}}
                <div class="rounded-2xl border border-gray-200 p-6">

                    <div class="flex flex-col gap-3
                                sm:flex-row sm:items-center
                                sm:justify-between">

                        <div>

                            <h2 class="font-bold text-gray-900">
                                Arabe tchadien romanisé
                            </h2>

                            <p class="mt-1 text-xs text-gray-500">
                                Enregistrez la phrase, écoutez-la,
                                puis vérifiez la transcription proposée.
                            </p>

                        </div>


                        <button
                            type="button"
                            id="sourceMicButton"
                            class="rounded-xl bg-red-50
                                   px-4 py-2 text-sm
                                   font-semibold text-red-700
                                   hover:bg-red-100"
                        >
                            🎙 Démarrer
                        </button>

                    </div>


                    <textarea
                        id="ar_td_latin"
                        name="ar_td_latin"
                        rows="9"
                        required
                        class="mt-5 w-full rounded-xl
                               border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                        placeholder="La transcription vocale apparaîtra ici..."
                    >{{ old('ar_td_latin') }}</textarea>


                    {{-- Lecteur audio --}}
                    <audio
                        id="sourceAudioPreview"
                        controls
                        class="mt-4 hidden w-full"
                    ></audio>


                    {{-- Informations --}}
                    <div class="mt-4 flex flex-col gap-2
                                sm:flex-row sm:items-center
                                sm:justify-between">

                        <p class="text-xs text-gray-500">
                            Nombre de mots :
                            <strong id="sourceWordCount">
                                0
                            </strong>
                        </p>

                        <span
                            id="sourceRecordingStatus"
                            class="text-xs font-semibold text-gray-400"
                        >
                            Prêt pour l'enregistrement
                        </span>

                    </div>


                    {{-- Barre état --}}
                    <div
                        id="sourceProgress"
                        class="mt-3 hidden h-1.5
                               overflow-hidden rounded-full
                               bg-gray-100"
                    >
                        <div
                            class="h-full w-full animate-pulse
                                   bg-red-500"
                        ></div>
                    </div>

                </div>


                {{-- =================================================
                     FRANÇAIS
                ================================================== --}}
                <div class="rounded-2xl border border-gray-200 p-6">

                    <div class="flex flex-col gap-3
                                sm:flex-row sm:items-center
                                sm:justify-between">

                        <div>

                            <h2 class="font-bold text-gray-900">
                                Français
                            </h2>

                            <p class="mt-1 text-xs text-gray-500">
                                Enregistrez la traduction française,
                                puis vérifiez la transcription.
                            </p>

                        </div>


                        <button
                            type="button"
                            id="targetMicButton"
                            class="rounded-xl bg-blue-50
                                   px-4 py-2 text-sm
                                   font-semibold text-blue-700
                                   hover:bg-blue-100"
                        >
                            🎙 Démarrer
                        </button>

                    </div>


                    <textarea
                        id="fr"
                        name="fr"
                        rows="9"
                        required
                        class="mt-5 w-full rounded-xl
                               border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                        placeholder="La transcription française apparaîtra ici..."
                    >{{ old('fr') }}</textarea>


                    {{-- Lecteur audio --}}
                    <audio
                        id="targetAudioPreview"
                        controls
                        class="mt-4 hidden w-full"
                    ></audio>


                    {{-- Informations --}}
                    <div class="mt-4 flex flex-col gap-2
                                sm:flex-row sm:items-center
                                sm:justify-between">

                        <p class="text-xs text-gray-500">
                            Nombre de mots :
                            <strong id="targetWordCount">
                                0
                            </strong>
                        </p>

                        <span
                            id="targetRecordingStatus"
                            class="text-xs font-semibold text-gray-400"
                        >
                            Prêt pour l'enregistrement
                        </span>

                    </div>


                    {{-- Barre état --}}
                    <div
                        id="targetProgress"
                        class="mt-3 hidden h-1.5
                               overflow-hidden rounded-full
                               bg-gray-100"
                    >
                        <div
                            class="h-full w-full animate-pulse
                                   bg-blue-500"
                        ></div>
                    </div>

                </div>

            </div>


            {{-- =====================================================
                 MÉTADONNÉES
            ====================================================== --}}
            <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2">

                {{-- Domaine --}}
                <div>

                    <label
                        for="domain"
                        class="text-sm font-semibold text-gray-700"
                    >
                        Domaine
                    </label>

                    <select
                        id="domain"
                        name="domain"
                        class="mt-2 w-full rounded-xl
                               border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                    >

                        <option value="">
                            Hériter de la source
                        </option>

                        @foreach([
                            'daily_life' => 'Vie quotidienne',
                            'education' => 'Éducation',
                            'health' => 'Santé',
                            'agriculture' => 'Agriculture',
                            'commerce' => 'Commerce',
                            'administration' => 'Administration',
                            'transport' => 'Transport',
                            'family' => 'Famille',
                            'culture' => 'Culture',
                            'religion' => 'Religion',
                            'security' => 'Sécurité',
                            'technology' => 'Technologie',
                            'conversation' => 'Conversation',
                            'other' => 'Autre',
                        ] as $value => $label)

                            <option
                                value="{{ $value }}"
                                @selected(
                                    old('domain') === $value
                                )
                            >
                                {{ $label }}
                            </option>

                        @endforeach

                    </select>

                </div>


                {{-- Registre --}}
                <div>

                    <label
                        for="register"
                        class="text-sm font-semibold text-gray-700"
                    >
                        Registre
                    </label>

                    <select
                        id="register"
                        name="register"
                        class="mt-2 w-full rounded-xl
                               border-gray-300
                               focus:border-blue-500
                               focus:ring-blue-500"
                    >

                        <option
                            value="general"
                            @selected(
                                old('register') === 'general'
                            )
                        >
                            Général
                        </option>

                        <option
                            value="spoken"
                            @selected(
                                old('register', 'spoken') === 'spoken'
                            )
                        >
                            Oral
                        </option>

                        <option
                            value="formal"
                            @selected(
                                old('register') === 'formal'
                            )
                        >
                            Formel
                        </option>

                        <option
                            value="religious"
                            @selected(
                                old('register') === 'religious'
                            )
                        >
                            Religieux
                        </option>

                    </select>

                </div>

            </div>


            {{-- =====================================================
                 CONTRÔLE HUMAIN
            ====================================================== --}}
            <div class="mt-8 rounded-xl border border-blue-200
                        bg-blue-50 p-5">

                <p class="font-semibold text-blue-800">
                    Contrôle humain obligatoire
                </p>

                <p class="mt-2 text-sm leading-6 text-blue-700">
                    Les transcriptions produites automatiquement sont
                    des propositions. Vérifiez et corrigez toujours
                    les textes avant leur ajout comme candidats au
                    corpus KÉLOU.
                </p>

            </div>


            {{-- =====================================================
                 AIDE
            ====================================================== --}}
            <div class="mt-5 rounded-xl border border-gray-200
                        bg-gray-50 p-5">

                <p class="font-semibold text-gray-800">
                    Fonctionnement
                </p>

                <div class="mt-3 grid grid-cols-1 gap-3
                            text-sm text-gray-600
                            md:grid-cols-4">

                    <div>
                        <strong>1.</strong>
                        Cliquez sur « Démarrer ».
                    </div>

                    <div>
                        <strong>2.</strong>
                        Parlez clairement.
                    </div>

                    <div>
                        <strong>3.</strong>
                        Cliquez sur « Arrêter ».
                    </div>

                    <div>
                        <strong>4.</strong>
                        Vérifiez la transcription.
                    </div>

                </div>

            </div>


            {{-- =====================================================
                 ACTIONS
            ====================================================== --}}
            <div class="mt-8 flex flex-col-reverse gap-3
                        sm:flex-row sm:justify-end">

                <a
                    href="{{ route('enrichment.index') }}"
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
                    Ajouter comme candidat
                </button>

            </div>

        </form>

    </div>


    {{-- =============================================================
         JAVASCRIPT - MEDIA RECORDER
    ============================================================== --}}
    <script>
        document.addEventListener(
            'DOMContentLoaded',
            function () {

                /*
                |--------------------------------------------------------------------------
                | Éléments
                |--------------------------------------------------------------------------
                */

                const csrfToken =
                    document.querySelector(
                        'meta[name="csrf-token"]'
                    )?.getAttribute('content');


                const sourceField =
                    document.getElementById(
                        'ar_td_latin'
                    );

                const targetField =
                    document.getElementById(
                        'fr'
                    );


                const sourceButton =
                    document.getElementById(
                        'sourceMicButton'
                    );

                const targetButton =
                    document.getElementById(
                        'targetMicButton'
                    );


                const sourceStatus =
                    document.getElementById(
                        'sourceRecordingStatus'
                    );

                const targetStatus =
                    document.getElementById(
                        'targetRecordingStatus'
                    );


                const sourcePreview =
                    document.getElementById(
                        'sourceAudioPreview'
                    );

                const targetPreview =
                    document.getElementById(
                        'targetAudioPreview'
                    );


                const sourceProgress =
                    document.getElementById(
                        'sourceProgress'
                    );

                const targetProgress =
                    document.getElementById(
                        'targetProgress'
                    );


                const sourceWordCount =
                    document.getElementById(
                        'sourceWordCount'
                    );

                const targetWordCount =
                    document.getElementById(
                        'targetWordCount'
                    );


                /*
                |--------------------------------------------------------------------------
                | Comptage des mots
                |--------------------------------------------------------------------------
                */

                function countWords(text) {

                    const cleaned =
                        text.trim();

                    if (!cleaned) {
                        return 0;
                    }

                    return cleaned
                        .split(/\s+/)
                        .filter(Boolean)
                        .length;
                }


                function updateCounts() {

                    sourceWordCount.textContent =
                        countWords(
                            sourceField.value
                        );

                    targetWordCount.textContent =
                        countWords(
                            targetField.value
                        );
                }


                sourceField.addEventListener(
                    'input',
                    updateCounts
                );

                targetField.addEventListener(
                    'input',
                    updateCounts
                );


                updateCounts();


                /*
                |--------------------------------------------------------------------------
                | Vérification navigateur
                |--------------------------------------------------------------------------
                */

                if (
                    !navigator.mediaDevices
                    || !navigator.mediaDevices.getUserMedia
                    || !window.MediaRecorder
                ) {

                    sourceStatus.textContent =
                        'Enregistrement audio non supporté';

                    targetStatus.textContent =
                        'Enregistrement audio non supporté';

                    sourceButton.disabled = true;
                    targetButton.disabled = true;

                    sourceButton.classList.add(
                        'opacity-50',
                        'cursor-not-allowed'
                    );

                    targetButton.classList.add(
                        'opacity-50',
                        'cursor-not-allowed'
                    );

                    return;
                }


                /*
                |--------------------------------------------------------------------------
                | Gestion d'un enregistreur
                |--------------------------------------------------------------------------
                */

                function createRecorder(config) {

                    const button =
                        config.button;

                    const status =
                        config.status;

                    const preview =
                        config.preview;

                    const progress =
                        config.progress;

                    const field =
                        config.field;

                    const target =
                        config.target;

                    const normalClasses =
                        config.normalClasses;


                    let mediaRecorder = null;

                    let stream = null;

                    let chunks = [];

                    let audioBlob = null;

                    let audioUrl = null;

                    let recording = false;


                    /*
                    |--------------------------------------------------------------------------
                    | Déterminer le format
                    |--------------------------------------------------------------------------
                    */

                    function getRecorderOptions() {

                        if (
                            MediaRecorder.isTypeSupported(
                                'audio/webm;codecs=opus'
                            )
                        ) {
                            return {
                                mimeType:
                                    'audio/webm;codecs=opus'
                            };
                        }


                        if (
                            MediaRecorder.isTypeSupported(
                                'audio/webm'
                            )
                        ) {
                            return {
                                mimeType:
                                    'audio/webm'
                            };
                        }


                        if (
                            MediaRecorder.isTypeSupported(
                                'audio/ogg;codecs=opus'
                            )
                        ) {
                            return {
                                mimeType:
                                    'audio/ogg;codecs=opus'
                            };
                        }


                        return {};
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Démarrer
                    |--------------------------------------------------------------------------
                    */

                    async function startRecording() {

                        try {

                            stream =
                                await navigator
                                    .mediaDevices
                                    .getUserMedia({
                                        audio: {
                                            echoCancellation:
                                                true,

                                            noiseSuppression:
                                                true,

                                            autoGainControl:
                                                true
                                        }
                                    });


                            chunks = [];


                            mediaRecorder =
                                new MediaRecorder(
                                    stream,
                                    getRecorderOptions()
                                );


                            mediaRecorder
                                .addEventListener(
                                    'dataavailable',
                                    function (event) {

                                        if (
                                            event.data
                                            && event.data.size > 0
                                        ) {
                                            chunks.push(
                                                event.data
                                            );
                                        }
                                    }
                                );


                            mediaRecorder
                                .addEventListener(
                                    'stop',
                                    async function () {

                                        const mimeType =
                                            mediaRecorder
                                                .mimeType
                                            || 'audio/webm';


                                        audioBlob =
                                            new Blob(
                                                chunks,
                                                {
                                                    type:
                                                        mimeType
                                                }
                                            );


                                        if (audioUrl) {
                                            URL.revokeObjectURL(
                                                audioUrl
                                            );
                                        }


                                        audioUrl =
                                            URL.createObjectURL(
                                                audioBlob
                                            );


                                        preview.src =
                                            audioUrl;

                                        preview.classList.remove(
                                            'hidden'
                                        );


                                        stopStream();


                                        status.textContent =
                                            'Audio enregistré. Transcription en cours...';


                                        progress.classList.remove(
                                            'hidden'
                                        );


                                        await transcribe(
                                            audioBlob,
                                            mimeType
                                        );


                                        progress.classList.add(
                                            'hidden'
                                        );
                                    }
                                );


                            mediaRecorder.start(
                                250
                            );


                            recording = true;


                            button.textContent =
                                '■ Arrêter';


                            button.classList.remove(
                                ...normalClasses
                            );


                            button.classList.add(
                                'bg-red-600',
                                'text-white'
                            );


                            status.textContent =
                                '🎙 Enregistrement en cours...';


                            progress.classList.remove(
                                'hidden'
                            );

                        } catch (error) {

                            console.error(
                                'Erreur microphone :',
                                error
                            );


                            if (
                                error.name
                                === 'NotAllowedError'
                            ) {

                                status.textContent =
                                    'Accès au microphone refusé';

                            } else if (
                                error.name
                                === 'NotFoundError'
                            ) {

                                status.textContent =
                                    'Aucun microphone détecté';

                            } else {

                                status.textContent =
                                    'Impossible d’accéder au microphone';
                            }


                            stopStream();
                        }
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Arrêter
                    |--------------------------------------------------------------------------
                    */

                    function stopRecording() {

                        if (
                            mediaRecorder
                            && mediaRecorder.state
                                !== 'inactive'
                        ) {
                            mediaRecorder.stop();
                        }


                        recording = false;


                        button.textContent =
                            '🎙 Démarrer';


                        button.classList.remove(
                            'bg-red-600',
                            'text-white'
                        );


                        button.classList.add(
                            ...normalClasses
                        );
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Libérer le micro
                    |--------------------------------------------------------------------------
                    */

                    function stopStream() {

                        if (!stream) {
                            return;
                        }


                        stream
                            .getTracks()
                            .forEach(
                                function (track) {
                                    track.stop();
                                }
                            );


                        stream = null;
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Transcription Laravel
                    |--------------------------------------------------------------------------
                    */

                    async function transcribe(
                        blob,
                        mimeType
                    ) {

                        try {

                            const formData =
                                new FormData();


                            let extension =
                                'webm';


                            if (
                                mimeType.includes(
                                    'ogg'
                                )
                            ) {
                                extension =
                                    'ogg';
                            }


                            const filename =
                                target
                                + '.'
                                + extension;


                            formData.append(
                                'audio',
                                blob,
                                filename
                            );


                            formData.append(
                                'target',
                                target
                            );


                            const response =
                                await fetch(
                                    "{{ route('enrichment.voice.transcribe') }}",
                                    {
                                        method:
                                            'POST',

                                        headers: {
                                            'X-CSRF-TOKEN':
                                                csrfToken,

                                            'Accept':
                                                'application/json'
                                        },

                                        body:
                                            formData
                                    }
                                );


                            let result = null;


                            try {

                                result =
                                    await response.json();

                            } catch (error) {

                                throw new Error(
                                    'Réponse invalide du serveur'
                                );
                            }


                            if (!response.ok) {

                                throw new Error(
                                    result.details
                                    || result.message
                                    || 'Erreur de transcription'
                                );
                            }


                            const transcription =
                                (
                                    result.text
                                    || ''
                                ).trim();


                            if (!transcription) {

                                throw new Error(
                                    'Aucun texte reconnu'
                                );
                            }


                            field.value =
                                transcription;


                            field.dispatchEvent(
                                new Event(
                                    'input',
                                    {
                                        bubbles:
                                            true
                                    }
                                )
                            );


                            updateCounts();


                            status.textContent =
                                '✓ Transcription terminée — vérifiez le texte.';

                        } catch (error) {

                            console.error(
                                'Erreur transcription :',
                                error
                            );


                            status.textContent =
                                'Erreur de transcription : '
                                + error.message;
                        }
                    }


                    /*
                    |--------------------------------------------------------------------------
                    | Bouton
                    |--------------------------------------------------------------------------
                    */

                    button.addEventListener(
                        'click',
                        function () {

                            if (!recording) {

                                startRecording();

                            } else {

                                stopRecording();
                            }
                        }
                    );


                    /*
                    |--------------------------------------------------------------------------
                    | Nettoyage
                    |--------------------------------------------------------------------------
                    */

                    window.addEventListener(
                        'beforeunload',
                        function () {

                            stopStream();

                            if (audioUrl) {

                                URL.revokeObjectURL(
                                    audioUrl
                                );
                            }
                        }
                    );
                }


                /*
                |--------------------------------------------------------------------------
                | Arabe tchadien
                |--------------------------------------------------------------------------
                */

                createRecorder({
                    button:
                        sourceButton,

                    status:
                        sourceStatus,

                    preview:
                        sourcePreview,

                    progress:
                        sourceProgress,

                    field:
                        sourceField,

                    target:
                        'source',

                    normalClasses: [
                        'bg-red-50',
                        'text-red-700'
                    ]
                });


                /*
                |--------------------------------------------------------------------------
                | Français
                |--------------------------------------------------------------------------
                */

                createRecorder({
                    button:
                        targetButton,

                    status:
                        targetStatus,

                    preview:
                        targetPreview,

                    progress:
                        targetProgress,

                    field:
                        targetField,

                    target:
                        'target',

                    normalClasses: [
                        'bg-blue-50',
                        'text-blue-700'
                    ]
                });

            }
        );
    </script>

</x-app-layout>