<?php

namespace App\Http\Controllers;

use App\Models\TranslationHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TranslationHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $histories = TranslationHistory::query()
            ->with([
                'translationModel:id,name,architecture',
            ])
            ->where(
                'user_id',
                $request->user()->id
            )
            ->latest()
            ->paginate(20);

        return view(
            'translate.history',
            compact('histories')
        );
    }


    public function feedback(
        Request $request,
        TranslationHistory $translationHistory
    ): RedirectResponse {

        abort_unless(
            (int) $translationHistory->user_id
                === (int) $request->user()->id,
            403
        );

        $validated = $request->validate([
            'rating' => [
                'required',
                'in:positive,negative',
            ],

            'feedback' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'suggested_translation' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $translationHistory->update([
            'rating' =>
                $validated['rating'],

            'feedback' =>
                $validated['feedback']
                ?? null,

            'suggested_translation' =>
                $validated[
                    'suggested_translation'
                ]
                ?? null,
        ]);

        return back()->with(
            'success',
            'Votre évaluation de la traduction a été enregistrée.'
        );
    }
}