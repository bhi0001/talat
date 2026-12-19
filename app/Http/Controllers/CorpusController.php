<?php

namespace App\Http\Controllers;

use App\Models\CorpusEntry;
use App\Services\CorpusPairIdentityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CorpusController extends Controller
{
    public function index(
        Request $request
    ): View {

        $query =
            CorpusEntry::query();

        /*
         * Recherche globale.
         */
        if (
            $request->filled('q')
        ) {
            $search = trim(
                $request
                    ->string('q')
                    ->toString()
            );

            $query->where(
                function ($subQuery)
                use ($search) {
                    $subQuery
                        ->where(
                            'ar_td_latin',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'fr',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'external_id',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'domain',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'register',
                            'like',
                            "%{$search}%"
                        );
                }
            );
        }

        /*
         * Filtres.
         */
        if (
            $request->filled('status')
        ) {
            $query->where(
                'status',
                $request
                    ->string('status')
                    ->toString()
            );
        }

        if (
            $request->filled('domain')
        ) {
            $query->where(
                'domain',
                $request
                    ->string('domain')
                    ->toString()
            );
        }

        if (
            $request->filled('register')
        ) {
            $query->where(
                'register',
                $request
                    ->string('register')
                    ->toString()
            );
        }

        if (
            $request->filled(
                'quality_min'
            )
        ) {
            $query->where(
                'quality_score',
                '>=',
                (float)
                $request->quality_min
            );
        }

        if (
            $request->filled(
                'quality_max'
            )
        ) {
            $query->where(
                'quality_score',
                '<=',
                (float)
                $request->quality_max
            );
        }

        /*
         * Tri.
         */
        $sort =
            $request->get(
                'sort',
                'id'
            );

        $direction =
            $request->get(
                'direction',
                'desc'
            );

        $allowedSorts = [
            'id',
            'external_id',
            'domain',
            'register',
            'quality_score',
            'status',
            'created_at',
        ];

        if (
            ! in_array(
                $sort,
                $allowedSorts,
                true
            )
        ) {
            $sort = 'id';
        }

        if (
            ! in_array(
                $direction,
                [
                    'asc',
                    'desc',
                ],
                true
            )
        ) {
            $direction = 'desc';
        }

        $query->orderBy(
            $sort,
            $direction
        );

        /*
         * Pagination.
         */
        $perPage =
            (int)
            $request->get(
                'per_page',
                25
            );

        if (
            ! in_array(
                $perPage,
                [
                    25,
                    50,
                    100,
                ],
                true
            )
        ) {
            $perPage = 25;
        }

        $entries =
            $query
                ->paginate(
                    $perPage
                )
                ->withQueryString();

        /*
         * Données des filtres.
         */
        $domains =
            CorpusEntry::query()
                ->whereNotNull(
                    'domain'
                )
                ->distinct()
                ->orderBy(
                    'domain'
                )
                ->pluck(
                    'domain'
                );

        $registers =
            CorpusEntry::query()
                ->whereNotNull(
                    'register'
                )
                ->distinct()
                ->orderBy(
                    'register'
                )
                ->pluck(
                    'register'
                );

        /*
         * Statistiques rapides.
         */
        $stats = [
            'total' =>
                CorpusEntry::count(),

            'validated' =>
                CorpusEntry::where(
                    'status',
                    'validated'
                )->count(),

            'pending' =>
                CorpusEntry::where(
                    'status',
                    'pending'
                )->count(),

            'rejected' =>
                CorpusEntry::where(
                    'status',
                    'rejected'
                )->count(),
        ];

        return view(
            'corpus.index',
            compact(
                'entries',
                'domains',
                'registers',
                'stats'
            )
        );
    }

    public function show(
        CorpusEntry $corpus
    ): View {

        $corpus->load([
            'validator',
            'validations.user',
        ]);

        return view(
            'corpus.show',
            [
                'entry' =>
                    $corpus,
            ]
        );
    }

    public function edit(
        CorpusEntry $corpus
    ): View {

        $domains =
            CorpusEntry::query()
                ->whereNotNull(
                    'domain'
                )
                ->distinct()
                ->orderBy(
                    'domain'
                )
                ->pluck(
                    'domain'
                );

        return view(
            'corpus.edit',
            [
                'entry' =>
                    $corpus,

                'domains' =>
                    $domains,
            ]
        );
    }

    public function update(
        Request $request,
        CorpusEntry $corpus,
        CorpusPairIdentityService $identity
    ): RedirectResponse {

        $validated =
            $request->validate([
                'ar_td_latin' => [
                    'required',
                    'string',
                    'max:5000',
                ],

                'fr' => [
                    'required',
                    'string',
                    'max:5000',
                ],

                'domain' => [
                    'required',
                    'string',
                    'max:100',
                ],

                'register' => [
                    'required',
                    'string',
                    'max:100',
                ],

                'quality_score' => [
                    'nullable',
                    'numeric',
                    'min:0',
                    'max:100',
                ],

                'issues' => [
                    'nullable',
                    'string',
                ],

                'suggestions' => [
                    'nullable',
                    'string',
                ],
            ]);

        /*
         * Normalisation légère des textes réellement stockés.
         */
        $validated['ar_td_latin'] =
            preg_replace(
                '/\s+/u',
                ' ',
                trim(
                    $validated[
                        'ar_td_latin'
                    ]
                )
            )
            ?? trim(
                $validated[
                    'ar_td_latin'
                ]
            );

        $validated['fr'] =
            preg_replace(
                '/\s+/u',
                ' ',
                trim(
                    $validated['fr']
                )
            )
            ?? trim(
                $validated['fr']
            );

        /*
         * Vérification avant l'écriture.
         *
         * On ignore l'entrée en cours afin qu'une modification
         * de ses métadonnées ne soit pas considérée comme
         * un doublon d'elle-même.
         */
        $existing =
            $identity->findExisting(
                $validated[
                    'ar_td_latin'
                ],
                $validated['fr'],
                $corpus->id
            );

        if ($existing) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    'Cette paire existe déjà dans le corpus KÉLOU '
                    . '(entrée #'
                    . $existing->id
                    . '). La modification a été annulée.'
                );
        }

        /*
         * Conversion des champs JSON saisis sous forme de texte.
         */
        foreach (
            [
                'issues',
                'suggestions',
            ]
            as $field
        ) {
            if (
                ! array_key_exists(
                    $field,
                    $validated
                )
                || $validated[$field]
                    === null
                || trim(
                    (string)
                    $validated[$field]
                ) === ''
            ) {
                $validated[$field] =
                    null;

                continue;
            }

            $raw = trim(
                (string)
                $validated[$field]
            );

            $decoded =
                json_decode(
                    $raw,
                    true
                );

            if (
                json_last_error()
                === JSON_ERROR_NONE
                && is_array(
                    $decoded
                )
            ) {
                $validated[$field] =
                    $decoded;

            } else {
                /*
                 * Un texte simple devient une liste à un élément.
                 */
                $validated[$field] = [
                    $raw,
                ];
            }
        }

        /*
         * Le modèle CorpusEntry recalculera automatiquement
         * pair_hash dans son événement saving().
         */
        $corpus->update(
            $validated
        );

        return redirect()
            ->route(
                'corpus.show',
                $corpus
            )
            ->with(
                'success',
                'La paire a été mise à jour avec succès.'
            );
    }
}