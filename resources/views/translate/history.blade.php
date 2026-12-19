<x-app-layout>

    <div class="mx-auto max-w-6xl">

        {{-- =========================================================
             EN-TÊTE
        ========================================================== --}}

        <div class="mb-8 flex flex-col gap-4
                    sm:flex-row sm:items-center
                    sm:justify-between">

            <div>
                <h1 class="text-3xl font-bold text-gray-900">
                    Historique des traductions
                </h1>

                <p class="mt-2 text-gray-500">
                    Consultez les traductions réalisées
                    avec KÉLOU ainsi que vos évaluations.
                </p>
            </div>


            <a
                href="{{ route('translate.index') }}"
                class="inline-flex items-center justify-center
                       rounded-xl border border-gray-300
                       bg-white px-4 py-2.5
                       text-sm font-semibold text-gray-700
                       shadow-sm hover:bg-gray-50"
            >
                ← Nouvelle traduction
            </a>

        </div>


        {{-- =========================================================
             MESSAGE SUCCÈS
        ========================================================== --}}

        @if(session('success'))

            <div class="mb-6 rounded-xl
                        border border-green-200
                        bg-green-50 p-4
                        text-green-700">

                {{ session('success') }}

            </div>

        @endif


        {{-- =========================================================
             HISTORIQUE
        ========================================================== --}}

        <div class="space-y-5">

            @forelse($histories as $history)

                <div class="rounded-2xl
                            border border-gray-200
                            bg-white p-6 shadow-sm">


                    {{-- Source / Traduction --}}

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

                        <div>

                            <p class="text-xs font-semibold
                                      uppercase tracking-wide
                                      text-gray-400">
                                Arabe tchadien romanisé
                            </p>

                            <p class="mt-2 leading-7 text-gray-800">
                                {{ $history->source_text }}
                            </p>

                        </div>


                        <div>

                            <p class="text-xs font-semibold
                                      uppercase tracking-wide
                                      text-gray-400">
                                Traduction française
                            </p>

                            <p class="mt-2 font-semibold
                                      leading-7 text-gray-900">
                                {{ $history->translated_text }}
                            </p>

                        </div>

                    </div>


                    {{-- Informations techniques --}}

                    <div class="mt-5 grid grid-cols-2 gap-4
                                border-t border-gray-100 pt-5
                                sm:grid-cols-3 lg:grid-cols-6">

                        <div>
                            <p class="text-xs uppercase text-gray-400">
                                Modèle
                            </p>

                            <p class="mt-1 text-sm font-semibold">
                                {{ $history->translationModel?->name ?? '—' }}
                            </p>
                        </div>


                        <div>
                            <p class="text-xs uppercase text-gray-400">
                                Architecture
                            </p>

                            <p class="mt-1 text-sm font-semibold">
                                {{ $history->architecture ?? '—' }}
                            </p>
                        </div>


                        <div>
                            <p class="text-xs uppercase text-gray-400">
                                Tokenizer
                            </p>

                            <p class="mt-1 text-sm font-semibold">
                                {{ $history->tokenizer ?? '—' }}
                            </p>
                        </div>


                        <div>
                            <p class="text-xs uppercase text-gray-400">
                                Décodage
                            </p>

                            <p class="mt-1 text-sm font-semibold">
                                {{ strtoupper(
                                    $history->decoding ?? '—'
                                ) }}
                            </p>
                        </div>


                        <div>
                            <p class="text-xs uppercase text-gray-400">
                                Beam
                            </p>

                            <p class="mt-1 text-sm font-semibold">
                                {{ $history->beam_size ?? '—' }}
                            </p>
                        </div>


                        <div>
                            <p class="text-xs uppercase text-gray-400">
                                Durée
                            </p>

                            <p class="mt-1 text-sm font-semibold">

                                @if(
                                    $history->inference_duration_seconds
                                    !== null
                                )

                                    {{
                                        number_format(
                                            (float)
                                            $history
                                                ->inference_duration_seconds,
                                            3,
                                            ',',
                                            ' '
                                        )
                                    }} s

                                @else

                                    —

                                @endif

                            </p>
                        </div>

                    </div>


                    {{-- Feedback --}}

                    <div class="mt-5 border-t
                                border-gray-100 pt-5">

                        @if($history->rating === 'positive')

                            <span class="inline-flex rounded-full
                                         bg-green-100
                                         px-3 py-1
                                         text-xs font-semibold
                                         text-green-700">
                                👍 Traduction correcte
                            </span>

                        @elseif($history->rating === 'negative')

                            <span class="inline-flex rounded-full
                                         bg-red-100
                                         px-3 py-1
                                         text-xs font-semibold
                                         text-red-700">
                                👎 Traduction incorrecte
                            </span>

                        @else

                            <span class="inline-flex rounded-full
                                         bg-gray-100
                                         px-3 py-1
                                         text-xs font-semibold
                                         text-gray-600">
                                Non évaluée
                            </span>

                        @endif


                        @if($history->suggested_translation)

                            <div class="mt-4 rounded-xl
                                        border border-blue-100
                                        bg-blue-50 p-4">

                                <p class="text-xs font-semibold
                                          uppercase text-blue-500">
                                    Correction proposée
                                </p>

                                <p class="mt-2 text-sm text-blue-900">
                                    {{ $history->suggested_translation }}
                                </p>

                            </div>

                        @endif


                        @if($history->feedback)

                            <div class="mt-4">

                                <p class="text-xs font-semibold
                                          uppercase text-gray-400">
                                    Commentaire
                                </p>

                                <p class="mt-2 text-sm text-gray-700">
                                    {{ $history->feedback }}
                                </p>

                            </div>

                        @endif

                    </div>


                    {{-- Date --}}

                    <div class="mt-5 text-right text-xs text-gray-400">

                        {{
                            $history->created_at
                                ?->format('d/m/Y à H:i')
                        }}

                    </div>

                </div>

            @empty

                <div class="rounded-2xl
                            border border-gray-200
                            bg-white p-10
                            text-center shadow-sm">

                    <h2 class="font-semibold text-gray-900">
                        Aucun historique
                    </h2>

                    <p class="mt-2 text-sm text-gray-500">
                        Effectuez votre première traduction
                        avec KÉLOU.
                    </p>


                    <a
                        href="{{ route('translate.index') }}"
                        class="mt-5 inline-flex rounded-xl
                               bg-blue-600 px-5 py-2.5
                               text-sm font-semibold
                               text-white hover:bg-blue-700"
                    >
                        Traduire maintenant
                    </a>

                </div>

            @endforelse

        </div>


        {{-- Pagination --}}

        @if($histories->hasPages())

            <div class="mt-8">
                {{ $histories->links() }}
            </div>

        @endif

    </div>

</x-app-layout>