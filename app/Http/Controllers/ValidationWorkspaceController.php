<?php

namespace App\Http\Controllers;

use App\Models\CorpusEntry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ValidationWorkspaceController extends Controller
{
    public function index(Request $request): View
    {
        /*
        |--------------------------------------------------------------------------
        | Statistiques globales
        |--------------------------------------------------------------------------
        */

        $totalPending = CorpusEntry::where('status', 'pending')->count();

        $totalValidated = CorpusEntry::where('status', 'validated')->count();

        $totalRejected = CorpusEntry::where('status', 'rejected')->count();

        /*
        |--------------------------------------------------------------------------
        | Élément actuellement affiché
        |--------------------------------------------------------------------------
        |
        | Si un ID est fourni dans l'URL, on essaie de charger cette paire.
        | Sinon, on prend automatiquement la première paire en attente.
        |
        */

        $entry = null;

        if ($request->filled('entry')) {
            $entry = CorpusEntry::where('status', 'pending')
                ->find($request->integer('entry'));
        }

        if (! $entry) {
            $entry = CorpusEntry::where('status', 'pending')
                ->orderBy('id')
                ->first();
        }

        /*
        |--------------------------------------------------------------------------
        | Navigation précédent / suivant
        |--------------------------------------------------------------------------
        */

        $previousEntry = null;
        $nextEntry = null;
        $position = 0;

        if ($entry) {
            $previousEntry = CorpusEntry::where('status', 'pending')
                ->where('id', '<', $entry->id)
                ->orderByDesc('id')
                ->first();

            $nextEntry = CorpusEntry::where('status', 'pending')
                ->where('id', '>', $entry->id)
                ->orderBy('id')
                ->first();

            $position = CorpusEntry::where('status', 'pending')
                ->where('id', '<=', $entry->id)
                ->count();
        }

        return view('validation.index', compact(
            'entry',
            'previousEntry',
            'nextEntry',
            'position',
            'totalPending',
            'totalValidated',
            'totalRejected'
        ));
    }
}