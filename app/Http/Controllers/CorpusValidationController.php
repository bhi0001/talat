<?php

namespace App\Http\Controllers;

use App\Models\CorpusEntry;
use App\Models\CorpusValidation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CorpusValidationController extends Controller
{
    public function validateEntry(
        Request $request,
        CorpusEntry $corpus
    ): RedirectResponse {
        $request->validate([
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        CorpusValidation::create([
            'corpus_entry_id' => $corpus->id,
            'user_id' => auth()->id(),
            'decision' => 'validated',
            'score' => $corpus->quality_score,
            'comment' => $request->comment,
            'previous_ar_td_latin' => $corpus->ar_td_latin,
            'previous_fr' => $corpus->fr,
            'new_ar_td_latin' => $corpus->ar_td_latin,
            'new_fr' => $corpus->fr,
        ]);

        $corpus->update([
            'status' => 'validated',
            'validated_by' => auth()->id(),
            'validated_at' => now(),
        ]);

        return back()->with(
            'success',
            'La paire a été validée avec succès.'
        );
    }

    public function reject(
        Request $request,
        CorpusEntry $corpus
    ): RedirectResponse {
        $validated = $request->validate([
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        CorpusValidation::create([
            'corpus_entry_id' => $corpus->id,
            'user_id' => auth()->id(),
            'decision' => 'rejected',
            'score' => $corpus->quality_score,
            'comment' => $validated['comment'],
            'previous_ar_td_latin' => $corpus->ar_td_latin,
            'previous_fr' => $corpus->fr,
            'new_ar_td_latin' => null,
            'new_fr' => null,
        ]);

        $corpus->update([
            'status' => 'rejected',
            'validated_by' => auth()->id(),
            'validated_at' => now(),
        ]);

        return back()->with(
            'success',
            'La paire a été rejetée.'
        );
    }

    public function pending(
        Request $request,
        CorpusEntry $corpus
    ): RedirectResponse {
        $request->validate([
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        CorpusValidation::create([
            'corpus_entry_id' => $corpus->id,
            'user_id' => auth()->id(),
            'decision' => 'pending',
            'score' => $corpus->quality_score,
            'comment' => $request->comment,
            'previous_ar_td_latin' => $corpus->ar_td_latin,
            'previous_fr' => $corpus->fr,
            'new_ar_td_latin' => $corpus->ar_td_latin,
            'new_fr' => $corpus->fr,
        ]);

        $corpus->update([
            'status' => 'pending',
            'validated_by' => null,
            'validated_at' => null,
        ]);

        return back()->with(
            'success',
            'La paire a été replacée en attente.'
        );
    }
}