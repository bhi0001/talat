<x-app-layout>

    <div class="mx-auto max-w-5xl space-y-6">

        {{-- En-tête --}}
        <div class="flex flex-col gap-4 sm:flex-row
                    sm:items-center sm:justify-between">

            <div>
                <h2 class="text-2xl font-bold text-slate-900">
                    Ajouter une donnée linguistique
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Enrichissement contrôlé du corpus KÉLOU.
                </p>
            </div>

            <a
                href="{{ route('corpus-submissions.index') }}"
                class="inline-flex items-center justify-center rounded-xl
                       border border-slate-300 bg-white px-4 py-2.5
                       text-sm font-semibold text-slate-700
                       hover:bg-slate-50"
            >
                Retour
            </a>

        </div>


        {{-- Erreurs --}}
        @if ($errors->any())
            <div class="rounded-xl border border-red-200
                        bg-red-50 p-5">

                <h3 class="font-semibold text-red-800">
                    Certaines informations doivent être corrigées.
                </h3>

                <ul class="mt-2 list-disc space-y-1 pl-5
                           text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

            </div>
        @endif


        {{-- Explication --}}
        <div class="rounded-2xl border border-blue-200
                    bg-blue-50 p-5">

            <h3 class="font-semibold text-blue-950">
                Fonctionnement
            </h3>

            <p class="mt-1 text-sm leading-6 text-blue-800">
                KÉLOU normalisera automatiquement la source,
                calculera son empreinte SHA-256, déterminera le type
                d'entrée et recherchera les doublons ou conflits avant
                validation humaine.
            </p>

        </div>


        <form
            method="POST"
            action="{{ route('corpus-submissions.store') }}"
            class="space-y-6"
        >
            @csrf


            {{-- Paire linguistique --}}
            <div class="rounded-2xl bg-white p-6 shadow-sm
                        ring-1 ring-slate-200">

                <h3 class="text-lg font-bold text-slate-900">
                    Paire linguistique
                </h3>

                <div class="mt-5 grid gap-5 lg:grid-cols-2">

                    <div>
                        <label
                            for="source"
                            class="block text-sm font-semibold text-slate-700"
                        >
                            Arabe tchadien romanisé
                            <span class="text-red-500">*</span>
                        </label>

                        <textarea
                            id="source"
                            name="source"
                            rows="5"
                            required
                            placeholder="Ex. nissita"
                            class="mt-2 w-full rounded-xl border-slate-300
                                   shadow-sm focus:border-blue-500
                                   focus:ring-blue-500"
                        >{{ old('source') }}</textarea>

                        <p class="mt-2 text-xs text-slate-500">
                            Un mot, une expression ou une phrase.
                        </p>
                    </div>


                    <div>
                        <label
                            for="target_fr"
                            class="block text-sm font-semibold text-slate-700"
                        >
                            Traduction française
                            <span class="text-red-500">*</span>
                        </label>

                        <textarea
                            id="target_fr"
                            name="target_fr"
                            rows="5"
                            required
                            placeholder="Ex. j'ai oublié"
                            class="mt-2 w-full rounded-xl border-slate-300
                                   shadow-sm focus:border-blue-500
                                   focus:ring-blue-500"
                        >{{ old('target_fr') }}</textarea>
                    </div>

                </div>

            </div>


            {{-- Classification --}}
            <div class="rounded-2xl bg-white p-6 shadow-sm
                        ring-1 ring-slate-200">

                <h3 class="text-lg font-bold text-slate-900">
                    Classification
                </h3>

                <div class="mt-5 grid gap-5 md:grid-cols-3">

                    <div>
                        <label
                            for="entry_type"
                            class="block text-sm font-semibold text-slate-700"
                        >
                            Type
                        </label>

                        <select
                            id="entry_type"
                            name="entry_type"
                            class="mt-2 w-full rounded-xl border-slate-300
                                   shadow-sm focus:border-blue-500
                                   focus:ring-blue-500"
                        >
                            <option value="auto">
                                Détection automatique
                            </option>

                            <option value="single_word"
                                @selected(old('entry_type') === 'single_word')>
                                Single word
                            </option>

                            <option value="short_sentence"
                                @selected(old('entry_type') === 'short_sentence')>
                                Phrase courte
                            </option>

                            <option value="medium_sentence"
                                @selected(old('entry_type') === 'medium_sentence')>
                                Phrase moyenne
                            </option>

                            <option value="long_sentence"
                                @selected(old('entry_type') === 'long_sentence')>
                                Phrase longue
                            </option>
                        </select>
                    </div>


                    <div>
                        <label
                            for="domain"
                            class="block text-sm font-semibold text-slate-700"
                        >
                            Domaine
                        </label>

                        <input
                            id="domain"
                            name="domain"
                            type="text"
                            value="{{ old('domain') }}"
                            placeholder="Conversation, santé..."
                            class="mt-2 w-full rounded-xl border-slate-300
                                   shadow-sm focus:border-blue-500
                                   focus:ring-blue-500"
                        >
                    </div>


                    <div>
                        <label
                            for="register"
                            class="block text-sm font-semibold text-slate-700"
                        >
                            Registre
                        </label>

                        <input
                            id="register"
                            name="register"
                            type="text"
                            value="{{ old('register') }}"
                            placeholder="Courant, familier..."
                            class="mt-2 w-full rounded-xl border-slate-300
                                   shadow-sm focus:border-blue-500
                                   focus:ring-blue-500"
                        >
                    </div>

                </div>

            </div>


            {{-- Provenance --}}
            <div class="rounded-2xl bg-white p-6 shadow-sm
                        ring-1 ring-slate-200">

                <h3 class="text-lg font-bold text-slate-900">
                    Provenance et traçabilité
                </h3>

                <div class="mt-5 grid gap-5 md:grid-cols-2">

                    <div>
                        <label
                            for="source_origin"
                            class="block text-sm font-semibold text-slate-700"
                        >
                            Origine de la source
                        </label>

                        <input
                            id="source_origin"
                            name="source_origin"
                            type="text"
                            value="{{ old(
                                'source_origin',
                                'Arabe tchadien — collecte humaine'
                            ) }}"
                            class="mt-2 w-full rounded-xl border-slate-300
                                   shadow-sm focus:border-blue-500
                                   focus:ring-blue-500"
                        >
                    </div>


                    <div>
                        <label
                            for="reference_origin"
                            class="block text-sm font-semibold text-slate-700"
                        >
                            Origine de la traduction
                        </label>

                        <input
                            id="reference_origin"
                            name="reference_origin"
                            type="text"
                            value="{{ old(
                                'reference_origin',
                                'Traduction française validée humainement'
                            ) }}"
                            class="mt-2 w-full rounded-xl border-slate-300
                                   shadow-sm focus:border-blue-500
                                   focus:ring-blue-500"
                        >
                    </div>


                    <div>
                        <label
                            for="collector"
                            class="block text-sm font-semibold text-slate-700"
                        >
                            Collecteur
                        </label>

                        <input
                            id="collector"
                            name="collector"
                            type="text"
                            value="{{ old(
                                'collector',
                                auth()->user()->name
                            ) }}"
                            class="mt-2 w-full rounded-xl border-slate-300
                                   shadow-sm focus:border-blue-500
                                   focus:ring-blue-500"
                        >
                    </div>

                </div>

            </div>


            {{-- Protection scientifique --}}
            <div class="rounded-2xl bg-white p-6 shadow-sm
                        ring-1 ring-slate-200">

                <h3 class="text-lg font-bold text-slate-900">
                    Utilisation scientifique
                </h3>


                <div class="mt-5 space-y-4">

                    <label
                        class="flex cursor-pointer gap-3 rounded-xl
                               border border-slate-200 p-4"
                    >

                        <input
                            type="checkbox"
                            name="eligible_for_training"
                            value="1"
                            @checked(old('eligible_for_training', true))
                            class="mt-1 rounded border-slate-300
                                   text-blue-700 focus:ring-blue-500"
                        >

                        <div>
                            <span class="font-semibold text-slate-800">
                                Éligible pour l'entraînement
                            </span>

                            <p class="mt-1 text-sm text-slate-500">
                                Après validation, cette donnée pourra
                                être intégrée au corpus utilisé pour une
                                future version du dataset.
                            </p>
                        </div>

                    </label>


                    <label
                        class="flex cursor-pointer gap-3 rounded-xl
                               border border-purple-200 bg-purple-50 p-4"
                    >

                        <input
                            type="checkbox"
                            name="is_independent_evaluation"
                            value="1"
                            @checked(old('is_independent_evaluation'))
                            class="mt-1 rounded border-purple-300
                                   text-purple-700 focus:ring-purple-500"
                        >

                        <div>
                            <span class="font-semibold text-purple-900">
                                Donnée d'évaluation indépendante
                            </span>

                            <p class="mt-1 text-sm text-purple-700">
                                Cette donnée sera automatiquement exclue
                                de l'entraînement afin d'éviter toute
                                fuite expérimentale.
                            </p>
                        </div>

                    </label>


                    <div>
                        <label
                            for="campaign_code"
                            class="block text-sm font-semibold text-slate-700"
                        >
                            Code de campagne
                        </label>

                        <input
                            id="campaign_code"
                            name="campaign_code"
                            type="text"
                            value="{{ old('campaign_code') }}"
                            placeholder="Ex. KELOU_HYBRID_INDEPENDENT_01"
                            class="mt-2 w-full rounded-xl border-slate-300
                                   shadow-sm focus:border-blue-500
                                   focus:ring-blue-500"
                        >
                    </div>

                </div>

            </div>


            {{-- Notes --}}
            <div class="rounded-2xl bg-white p-6 shadow-sm
                        ring-1 ring-slate-200">

                <label
                    for="notes"
                    class="block text-sm font-semibold text-slate-700"
                >
                    Notes linguistiques
                </label>

                <textarea
                    id="notes"
                    name="notes"
                    rows="4"
                    placeholder="Variante, contexte, précision sémantique..."
                    class="mt-2 w-full rounded-xl border-slate-300
                           shadow-sm focus:border-blue-500
                           focus:ring-blue-500"
                >{{ old('notes') }}</textarea>

            </div>


            {{-- Actions --}}
            <div class="flex flex-col-reverse gap-3 sm:flex-row
                        sm:justify-end">

                <a
                    href="{{ route('corpus-submissions.index') }}"
                    class="inline-flex justify-center rounded-xl
                           border border-slate-300 bg-white px-5 py-3
                           text-sm font-semibold text-slate-700
                           hover:bg-slate-50"
                >
                    Annuler
                </a>

                <button
                    type="submit"
                    class="inline-flex justify-center rounded-xl
                           bg-blue-700 px-6 py-3 text-sm font-semibold
                           text-white shadow-sm hover:bg-blue-800"
                >
                    Enregistrer pour validation
                </button>

            </div>

        </form>

    </div>

</x-app-layout>