<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportCorpusRequest;
use App\Services\CorpusImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CorpusImportController extends Controller
{
    public function create(): View
    {
        return view(
            'corpus.import'
        );
    }

    public function store(
        ImportCorpusRequest $request,
        CorpusImportService $service
    ): RedirectResponse {

        $file =
            $request->file(
                'dataset'
            );

        /*
         * Copie conservée pour la traçabilité.
         */
        $storedPath =
            $file->store(
                'corpus-imports',
                'local'
            );

        try {

            $import =
                $service->import(
                    $file->getRealPath(),
                    auth()->id(),
                    $file->getClientOriginalName(),
                    $storedPath
                );

            return redirect()
                ->route(
                    'corpus.index'
                )
                ->with(
                    'success',
                    'Import terminé : '
                    . $import->imported_rows
                    . ' nouvelle(s) paire(s), '
                    . $import->duplicate_rows
                    . ' doublon(s) ignoré(s), '
                    . $import->rejected_rows
                    . ' ligne(s) rejetée(s).'
                );

        } catch (\Throwable $e) {

            report($e);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Échec de l’import : '
                    . $e->getMessage()
                );
        }
    }
}