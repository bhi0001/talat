<x-app-layout>

    <div class="mx-auto max-w-4xl">

        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">
                Importer un corpus
            </h1>

            <p class="mt-2 text-gray-500">
                Importez un fichier CSV contenant des paires
                arabe tchadien romanisé–français.
            </p>
        </div>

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
                    Le fichier n'a pas pu être validé.
                </p>

                <ul class="mt-2 list-disc pl-5 text-sm text-red-600">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="rounded-2xl border border-gray-200
                    bg-white p-8 shadow-sm">

            <form
                method="POST"
                action="{{ route('corpus.import.store') }}"
                enctype="multipart/form-data"
            >
                @csrf

                <label
                    for="dataset"
                    class="block text-sm font-semibold text-gray-700"
                >
                    Dataset CSV
                </label>

                <input
                    id="dataset"
                    name="dataset"
                    type="file"
                    accept=".csv,text/csv"
                    required
                    class="mt-3 block w-full rounded-xl
                           border border-gray-300 bg-white
                           p-3 text-sm"
                >

                <div class="mt-6 rounded-xl bg-blue-50
                            p-5 text-sm text-blue-800">

                    <p class="font-semibold">
                        Format attendu
                    </p>

                    <p class="mt-2">
                        Encodage UTF-8 et séparateur point-virgule (;).
                    </p>

                    <p class="mt-2 font-mono text-xs">
                        id;idx;ar;fr;status;domain;quality_score;issues;suggestions
                    </p>
                </div>

                <div class="mt-8 flex justify-end gap-3">

                    <a
                        href="{{ route('corpus.index') }}"
                        class="rounded-xl border border-gray-300
                               px-5 py-3 text-sm font-semibold
                               text-gray-700 hover:bg-gray-50"
                    >
                        Annuler
                    </a>

                    <button
                        type="submit"
                        class="rounded-xl bg-blue-600 px-6 py-3
                               text-sm font-semibold text-white
                               hover:bg-blue-700"
                    >
                        Importer le corpus
                    </button>

                </div>

            </form>

        </div>

    </div>

</x-app-layout>