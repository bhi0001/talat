<x-app-layout>

    <div class="mx-auto max-w-6xl">

        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">
                Importer des candidats
            </h1>

            <p class="mt-2 text-gray-500">
                Ajoutez de nouvelles paires pour renforcer le corpus KÉLOU.
                Elles seront validées avant intégration au corpus principal.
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


        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            <form
                method="POST"
                action="{{ route('enrichment.import.store') }}"
                class="rounded-2xl border border-gray-200
                       bg-white p-8 shadow-sm lg:col-span-2"
            >

                @csrf


                {{-- Source --}}
                <div>

                    <label class="text-sm font-semibold text-gray-700">
                        Source documentaire *
                    </label>

                    <select
                        name="corpus_source_id"
                        required
                        class="mt-2 w-full rounded-xl border-gray-300"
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
                                @if($source->domain)
                                    — {{ $source->domain }}
                                @endif
                            </option>

                        @endforeach

                    </select>

                </div>


                {{-- Nom du lot --}}
                <div class="mt-5">

                    <label class="text-sm font-semibold text-gray-700">
                        Nom du lot *
                    </label>

                    <input
                        type="text"
                        name="batch_name"
                        required
                        value="{{ old(
                            'batch_name',
                            'Enrichissement manuel '
                            . now()->format('d-m-Y')
                        ) }}"
                        class="mt-2 w-full rounded-xl border-gray-300"
                    >

                </div>


                {{-- Source KÉLOU --}}
                <div class="mt-6">

                    <label class="text-sm font-semibold text-gray-700">
                        Arabe tchadien romanisé *
                    </label>

                    <textarea
                        name="ar_td_latin"
                        rows="5"
                        required
                        class="mt-2 w-full rounded-xl border-gray-300"
                        placeholder="Saisissez la phrase source..."
                    >{{ old('ar_td_latin') }}</textarea>

                    <p class="mt-2 text-xs text-gray-500">
                        Alphabet latin uniquement selon la convention KÉLOU.
                    </p>

                </div>


                {{-- Français --}}
                <div class="mt-6">

                    <label class="text-sm font-semibold text-gray-700">
                        Traduction française *
                    </label>

                    <textarea
                        name="fr"
                        rows="5"
                        required
                        class="mt-2 w-full rounded-xl border-gray-300"
                        placeholder="Saisissez la traduction française..."
                    >{{ old('fr') }}</textarea>

                </div>


                {{-- Métadonnées --}}
                <div class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2">

                    <div>

                        <label class="text-sm font-semibold text-gray-700">
                            Domaine
                        </label>

                        <select
                            name="domain"
                            class="mt-2 w-full rounded-xl border-gray-300"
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
                                    @selected(old('domain') === $value)
                                >
                                    {{ $label }}
                                </option>

                            @endforeach

                        </select>

                    </div>


                    <div>

                        <label class="text-sm font-semibold text-gray-700">
                            Registre
                        </label>

                        <select
                            name="register"
                            class="mt-2 w-full rounded-xl border-gray-300"
                        >

                            <option value="general">
                                Général
                            </option>

                            <option value="narrative">
                                Narratif
                            </option>

                            <option value="formal">
                                Formel
                            </option>

                            <option value="spoken">
                                Oral
                            </option>

                            <option value="religious">
                                Religieux
                            </option>

                        </select>

                    </div>

                </div>


                <button
                    type="submit"
                    class="mt-8 w-full rounded-xl
                           bg-blue-600 px-6 py-3
                           text-sm font-semibold text-white
                           hover:bg-blue-700"
                >
                    Ajouter comme candidat
                </button>

            </form>


            {{-- Règles --}}
            <div class="rounded-2xl border border-gray-200
                        bg-white p-6 shadow-sm">

                <h2 class="font-bold text-gray-900">
                    Politique de renforcement
                </h2>

                <div class="mt-5 space-y-4 text-sm text-gray-600">

                    <div>
                        <p class="font-semibold text-gray-800">
                            1–4 mots
                        </p>
                        <p>
                            Court — accepté mais à enrichir.
                        </p>
                    </div>

                    <div>
                        <p class="font-semibold text-gray-800">
                            5–7 mots
                        </p>
                        <p>
                            Acceptable.
                        </p>
                    </div>

                    <div>
                        <p class="font-semibold text-blue-700">
                            8–15 mots
                        </p>
                        <p>
                            Zone recommandée.
                        </p>
                    </div>

                    <div>
                        <p class="font-semibold text-green-700">
                            16–25 mots
                        </p>
                        <p>
                            Phrase riche.
                        </p>
                    </div>

                    <div>
                        <p class="font-semibold text-yellow-700">
                            26–40 mots
                        </p>
                        <p>
                            Contrôle conseillé.
                        </p>
                    </div>

                    <div>
                        <p class="font-semibold text-red-700">
                            Plus de 40 mots
                        </p>
                        <p>
                            Segmentation recommandée.
                        </p>
                    </div>

                </div>

            </div>

        </div>

    </div>

</x-app-layout>