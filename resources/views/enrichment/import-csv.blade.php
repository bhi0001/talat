<x-app-layout>

    <div class="mx-auto max-w-5xl">

        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">
                Import CSV du renforcement
            </h1>

            <p class="mt-2 text-gray-500">
                Importez plusieurs nouvelles paires dans un seul lot.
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


        @if(session('error'))
            <div class="mb-6 rounded-xl border border-red-200
                        bg-red-50 p-4 text-red-700">
                {{ session('error') }}
            </div>
        @endif


        <form
            method="POST"
            action="{{ route('enrichment.import.csv.store') }}"
            enctype="multipart/form-data"
            class="rounded-2xl border border-gray-200
                   bg-white p-8 shadow-sm"
        >

            @csrf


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
                        </option>
                    @endforeach
                </select>
            </div>


            <div class="mt-6">
                <label class="text-sm font-semibold text-gray-700">
                    Nom du lot *
                </label>

                <input
                    type="text"
                    name="batch_name"
                    required
                    value="{{ old(
                        'batch_name',
                        'Enrichissement CSV '
                        . now()->format('d-m-Y H:i')
                    ) }}"
                    class="mt-2 w-full rounded-xl border-gray-300"
                >
            </div>


            <div class="mt-6">
                <label class="text-sm font-semibold text-gray-700">
                    Fichier CSV *
                </label>

                <input
                    type="file"
                    name="file"
                    accept=".csv,.txt,text/csv"
                    required
                    class="mt-2 block w-full rounded-xl
                           border border-gray-300 bg-white p-3"
                >
            </div>


            <div class="mt-8 rounded-xl bg-blue-50 p-5">

                <p class="font-semibold text-blue-800">
                    Format attendu
                </p>

                <code class="mt-3 block overflow-x-auto
                             rounded-lg bg-white p-4
                             text-xs text-gray-700">
                    ar_td_latin,fr,domain,register,external_reference
                </code>

                <p class="mt-3 text-sm text-blue-700">
                    Les colonnes obligatoires sont
                    <strong>ar_td_latin</strong> et
                    <strong>fr</strong>.
                </p>

            </div>


            <div class="mt-8 flex justify-end gap-3">

                <a
                    href="{{ route('enrichment.index') }}"
                    class="rounded-xl border border-gray-300
                           px-5 py-3 text-sm font-semibold
                           text-gray-700 hover:bg-gray-50"
                >
                    Annuler
                </a>

                <button
                    type="submit"
                    class="rounded-xl bg-blue-600
                           px-6 py-3 text-sm font-semibold
                           text-white hover:bg-blue-700"
                >
                    Importer le CSV
                </button>

            </div>

        </form>

    </div>

</x-app-layout>