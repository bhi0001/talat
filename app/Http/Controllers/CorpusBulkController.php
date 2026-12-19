<?php

namespace App\Http\Controllers;

use App\Models\CorpusEntry;
use App\Models\CorpusValidation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CorpusBulkController extends Controller
{
    public function action(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'entries' => [
                'required',
                'array',
                'min:1',
            ],

            'entries.*' => [
                'integer',
                'exists:corpus_entries,id',
            ],

            'bulk_action' => [
                'required',
                'in:validate,reject,pending,domain',
            ],

            'domain' => [
                'nullable',
                'string',
                'max:100',
            ],

            'comment' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $ids = $validated['entries'];
        $action = $validated['bulk_action'];

        if ($action === 'domain' && empty($validated['domain'])) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Veuillez sélectionner ou saisir un domaine.'
                );
        }

        if ($action === 'reject' && empty($validated['comment'])) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Un motif est obligatoire pour un rejet en masse.'
                );
        }

        DB::transaction(function () use (
            $ids,
            $action,
            $validated
        ) {
            $entries = CorpusEntry::query()
                ->whereIn('id', $ids)
                ->get();

            foreach ($entries as $entry) {

                switch ($action) {

                    case 'validate':

                        CorpusValidation::create([
                            'corpus_entry_id' => $entry->id,
                            'user_id' => auth()->id(),
                            'decision' => 'validated',
                            'score' => $entry->quality_score,
                            'comment' => $validated['comment'] ?? null,
                            'previous_ar_td_latin' => $entry->ar_td_latin,
                            'previous_fr' => $entry->fr,
                            'new_ar_td_latin' => $entry->ar_td_latin,
                            'new_fr' => $entry->fr,
                        ]);

                        $entry->update([
                            'status' => 'validated',
                            'validated_by' => auth()->id(),
                            'validated_at' => now(),
                        ]);

                        break;


                    case 'reject':

                        CorpusValidation::create([
                            'corpus_entry_id' => $entry->id,
                            'user_id' => auth()->id(),
                            'decision' => 'rejected',
                            'score' => $entry->quality_score,
                            'comment' => $validated['comment'],
                            'previous_ar_td_latin' => $entry->ar_td_latin,
                            'previous_fr' => $entry->fr,
                            'new_ar_td_latin' => null,
                            'new_fr' => null,
                        ]);

                        $entry->update([
                            'status' => 'rejected',
                            'validated_by' => auth()->id(),
                            'validated_at' => now(),
                        ]);

                        break;


                    case 'pending':

                        CorpusValidation::create([
                            'corpus_entry_id' => $entry->id,
                            'user_id' => auth()->id(),
                            'decision' => 'pending',
                            'score' => $entry->quality_score,
                            'comment' => $validated['comment'] ?? null,
                            'previous_ar_td_latin' => $entry->ar_td_latin,
                            'previous_fr' => $entry->fr,
                            'new_ar_td_latin' => $entry->ar_td_latin,
                            'new_fr' => $entry->fr,
                        ]);

                        $entry->update([
                            'status' => 'pending',
                            'validated_by' => null,
                            'validated_at' => null,
                        ]);

                        break;


                    case 'domain':

                        $entry->update([
                            'domain' => $validated['domain'],
                        ]);

                        break;
                }
            }
        });

        $messages = [
            'validate' => 'Les paires sélectionnées ont été validées.',
            'reject' => 'Les paires sélectionnées ont été rejetées.',
            'pending' => 'Les paires sélectionnées ont été remises en attente.',
            'domain' => 'Le domaine des paires sélectionnées a été modifié.',
        ];

        return back()->with(
            'success',
            $messages[$action]
        );
    }
}