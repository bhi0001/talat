<?php

namespace App\Http\Controllers;

use App\Models\CorpusEntry;
use App\Models\CorpusSubmission;
use App\Services\CorpusSubmissionImportService;
use App\Services\CorpusSubmissionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class CorpusSubmissionController extends Controller
{
    public function __construct(
        private readonly CorpusSubmissionService $submissionService,
        private readonly CorpusSubmissionImportService $importService
    ) {
    }

    /**
     * Liste des données proposées pour enrichir le corpus.
     */
    public function index(Request $request): View
    {
        $query = CorpusSubmission::query()
            ->latest();

        if ($request->filled('status')) {
            $query->where(
                'status',
                $request->string('status')->toString()
            );
        }

        if ($request->filled('entry_type')) {
            $query->where(
                'entry_type',
                $request->string('entry_type')->toString()
            );
        }

        if ($request->filled('search')) {
            $search = trim(
                $request->string('search')->toString()
            );

            $query->where(function ($subQuery) use ($search) {
                $subQuery
                    ->where(
                        'source',
                        'like',
                        '%' . $search . '%'
                    )
                    ->orWhere(
                        'target_fr',
                        'like',
                        '%' . $search . '%'
                    );
            });
        }

        $submissions = $query
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'total' =>
                CorpusSubmission::count(),

            'draft' =>
                CorpusSubmission::where(
                    'status',
                    CorpusSubmission::STATUS_DRAFT
                )->count(),

            'pending' =>
                CorpusSubmission::where(
                    'status',
                    CorpusSubmission::STATUS_PENDING
                )->count(),

            'validated' =>
                CorpusSubmission::where(
                    'status',
                    CorpusSubmission::STATUS_VALIDATED
                )->count(),

            'rejected' =>
                CorpusSubmission::where(
                    'status',
                    CorpusSubmission::STATUS_REJECTED
                )->count(),

            'imported' =>
                CorpusSubmission::where(
                    'status',
                    CorpusSubmission::STATUS_IMPORTED
                )->count(),

            'single_words' =>
                CorpusSubmission::where(
                    'entry_type',
                    'single_word'
                )->count(),

            'duplicates' =>
                CorpusSubmission::where(
                    'duplicate_exact',
                    true
                )->count(),

            'conflicts' =>
                CorpusSubmission::where(
                    'source_conflict',
                    true
                )->count(),

            'conflicts_unresolved' =>
                CorpusSubmission::where(
                    'source_conflict',
                    true
                )
                    ->where(
                        'conflict_resolution',
                        CorpusSubmission::CONFLICT_UNRESOLVED
                    )
                    ->count(),

            'conflicts_accepted_variant' =>
                CorpusSubmission::where(
                    'source_conflict',
                    true
                )
                    ->where(
                        'conflict_resolution',
                        CorpusSubmission::CONFLICT_ACCEPTED_VARIANT
                    )
                    ->count(),

            'conflicts_rejected' =>
                CorpusSubmission::where(
                    'source_conflict',
                    true
                )
                    ->where(
                        'conflict_resolution',
                        CorpusSubmission::CONFLICT_REJECTED
                    )
                    ->count(),

            'independent_evaluation' =>
                CorpusSubmission::where(
                    'is_independent_evaluation',
                    true
                )->count(),
        ];

        return view(
            'corpus-submissions.index',
            compact(
                'submissions',
                'stats'
            )
        );
    }

    /**
     * Formulaire d'ajout.
     */
    public function create(): View
    {
        return view(
            'corpus-submissions.create'
        );
    }

    /**
     * Enregistrement d'une nouvelle donnée linguistique.
     */
    public function store(
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'source' => [
                'required',
                'string',
                'max:5000',
            ],

            'target_fr' => [
                'required',
                'string',
                'max:5000',
            ],

            'entry_type' => [
                'nullable',
                'in:auto,single_word,short_sentence,medium_sentence,long_sentence',
            ],

            'domain' => [
                'nullable',
                'string',
                'max:255',
            ],

            'register' => [
                'nullable',
                'string',
                'max:255',
            ],

            'source_origin' => [
                'nullable',
                'string',
                'max:255',
            ],

            'reference_origin' => [
                'nullable',
                'string',
                'max:255',
            ],

            'collector' => [
                'nullable',
                'string',
                'max:255',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'eligible_for_training' => [
                'nullable',
                'boolean',
            ],

            'is_independent_evaluation' => [
                'nullable',
                'boolean',
            ],

            'campaign_code' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        $validated['entry_type'] =
            $validated['entry_type']
            ?? 'auto';

        $validated['status'] =
            CorpusSubmission::STATUS_PENDING;

        $validated['created_by'] =
            auth()->id();

        $validated['eligible_for_training'] =
            $request->boolean(
                'eligible_for_training'
            );

        $validated[
            'is_independent_evaluation'
        ] =
            $request->boolean(
                'is_independent_evaluation'
            );

        if (
            $validated[
                'is_independent_evaluation'
            ]
        ) {
            $validated[
                'eligible_for_training'
            ] = false;
        }

        $submission =
            $this->submissionService->create(
                $validated
            );

        if ($submission->duplicate_exact) {
            return redirect()
                ->route(
                    'corpus-submissions.index'
                )
                ->with(
                    'warning',
                    'La donnée a été enregistrée, mais KÉLOU a détecté un doublon exact. Elle devra être examinée avant validation.'
                );
        }

        if ($submission->source_conflict) {
            return redirect()
                ->route(
                    'corpus-submissions.index'
                )
                ->with(
                    'warning',
                    'La donnée a été enregistrée, mais cette source possède déjà une autre traduction. Une vérification linguistique est nécessaire.'
                );
        }

        return redirect()
            ->route(
                'corpus-submissions.index'
            )
            ->with(
                'success',
                'La donnée linguistique a été ajoutée à la zone de collecte et placée en attente de validation.'
            );
    }

    /**
     * Affichage détaillé d'une proposition.
     */
    public function show(
        CorpusSubmission $corpusSubmission
    ): View {
        $canImport =
            $this->importService->canImport(
                $corpusSubmission
            );

        $officialTranslations = collect();

        if (
            $corpusSubmission->source_conflict
            && filled($corpusSubmission->source_normalized)
        ) {
            $officialTranslations =
                CorpusEntry::query()
                    ->whereNotNull('ar_td_latin')
                    ->get([
                        'id',
                        'ar_td_latin',
                        'fr',
                        'domain',
                        'register',
                        'status',
                    ])
                    ->filter(function (CorpusEntry $entry) use (
                        $corpusSubmission
                    ) {
                        return $this->submissionService
                                ->normalizeSource(
                                    (string) $entry->ar_td_latin
                                )
                            === $corpusSubmission->source_normalized;
                    })
                    ->values();
        }

        return view(
            'corpus-submissions.show',
            compact(
                'corpusSubmission',
                'canImport',
                'officialTranslations'
            )
        );
    }

    /**
     * Valider scientifiquement une proposition.
     */
    public function validateSubmission(
        CorpusSubmission $corpusSubmission
    ): RedirectResponse {
        if (
            $corpusSubmission->status
            === CorpusSubmission::STATUS_IMPORTED
        ) {
            return redirect()
                ->route(
                    'corpus-submissions.show',
                    $corpusSubmission
                )
                ->with(
                    'warning',
                    'Cette proposition a déjà été importée dans le corpus officiel.'
                );
        }

        if ($corpusSubmission->duplicate_exact) {
            return redirect()
                ->route(
                    'corpus-submissions.show',
                    $corpusSubmission
                )
                ->with(
                    'warning',
                    'Validation impossible : cette proposition est identifiée comme un doublon exact.'
                );
        }

        if ($corpusSubmission->source_conflict) {
            if (! $corpusSubmission->hasAcceptedVariant()) {
                return redirect()
                    ->route(
                        'corpus-submissions.show',
                        $corpusSubmission
                    )
                    ->with(
                        'warning',
                        'Validation impossible : le conflit de traduction doit d’abord être accepté comme variante légitime.'
                    );
            }

            if (
                ! $corpusSubmission
                    ->hasCompleteConflictResolutionTrace()
            ) {
                return redirect()
                    ->route(
                        'corpus-submissions.show',
                        $corpusSubmission
                    )
                    ->with(
                        'warning',
                        'Validation impossible : la résolution du conflit est incomplète.'
                    );
            }
        }

        DB::transaction(function () use ($corpusSubmission) {
            $corpusSubmission->update([
                'status' =>
                    CorpusSubmission::STATUS_VALIDATED,
                'validated_by' =>
                    auth()->id(),
                'validated_at' =>
                    now(),
                'rejection_reason' =>
                    null,
            ]);
        });

        return redirect()
            ->route(
                'corpus-submissions.show',
                $corpusSubmission
            )
            ->with(
                'success',
                'La proposition a été validée avec succès.'
            );
    }

    /**
     * Rejeter une proposition.
     */
    public function reject(
        Request $request,
        CorpusSubmission $corpusSubmission
    ): RedirectResponse {
        $validated = $request->validate([
            'rejection_reason' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        if (
            $corpusSubmission->status
            === CorpusSubmission::STATUS_IMPORTED
        ) {
            return redirect()
                ->route(
                    'corpus-submissions.show',
                    $corpusSubmission
                )
                ->with(
                    'warning',
                    'Cette proposition a déjà été importée dans le corpus officiel et ne peut plus être rejetée depuis cette interface.'
                );
        }

        DB::transaction(function () use (
            $corpusSubmission,
            $validated
        ) {
            $corpusSubmission->update([
                'status' =>
                    CorpusSubmission::STATUS_REJECTED,
                'validated_by' =>
                    auth()->id(),
                'validated_at' =>
                    now(),
                'rejection_reason' =>
                    $validated['rejection_reason'],
            ]);
        });

        return redirect()
            ->route(
                'corpus-submissions.show',
                $corpusSubmission
            )
            ->with(
                'success',
                'La proposition a été rejetée et la justification a été enregistrée.'
            );
    }

    /**
     * Accepter un conflit comme variante linguistique légitime.
     */
    public function acceptConflictAsVariant(
        Request $request,
        CorpusSubmission $corpusSubmission
    ): RedirectResponse {
        $validated = $request->validate([
            'conflict_resolution_reason' => [
                'required',
                'string',
                'max:3000',
            ],
        ]);

        try {
            $this->submissionService
                ->acceptConflictAsVariant(
                    $corpusSubmission,
                    (int) auth()->id(),
                    $validated[
                        'conflict_resolution_reason'
                    ]
                );

            return redirect()
                ->route(
                    'corpus-submissions.show',
                    $corpusSubmission
                )
                ->with(
                    'success',
                    'Le conflit a été accepté comme variante linguistique légitime. La proposition doit maintenant être validée scientifiquement avant import.'
                );
        } catch (DomainException $exception) {
            return redirect()
                ->route(
                    'corpus-submissions.show',
                    $corpusSubmission
                )
                ->with(
                    'warning',
                    $exception->getMessage()
                );
        }
    }

    /**
     * Rejeter explicitement un conflit linguistique.
     */
    public function rejectConflict(
        Request $request,
        CorpusSubmission $corpusSubmission
    ): RedirectResponse {
        $validated = $request->validate([
            'conflict_resolution_reason' => [
                'required',
                'string',
                'max:3000',
            ],
        ]);

        try {
            $this->submissionService
                ->rejectConflict(
                    $corpusSubmission,
                    (int) auth()->id(),
                    $validated[
                        'conflict_resolution_reason'
                    ]
                );

            return redirect()
                ->route(
                    'corpus-submissions.show',
                    $corpusSubmission
                )
                ->with(
                    'success',
                    'Le conflit linguistique a été rejeté et la décision a été tracée.'
                );
        } catch (DomainException $exception) {
            return redirect()
                ->route(
                    'corpus-submissions.show',
                    $corpusSubmission
                )
                ->with(
                    'warning',
                    $exception->getMessage()
                );
        }
    }

    /**
     * Réinitialiser la décision de résolution d'un conflit.
     */
    public function resetConflictResolution(
        CorpusSubmission $corpusSubmission
    ): RedirectResponse {
        try {
            $this->submissionService
                ->resetConflictResolution(
                    $corpusSubmission
                );

            return redirect()
                ->route(
                    'corpus-submissions.show',
                    $corpusSubmission
                )
                ->with(
                    'success',
                    'La décision de résolution du conflit a été réinitialisée. La proposition est de nouveau en attente d’expertise.'
                );
        } catch (DomainException $exception) {
            return redirect()
                ->route(
                    'corpus-submissions.show',
                    $corpusSubmission
                )
                ->with(
                    'warning',
                    $exception->getMessage()
                );
        }
    }

    /**
     * Remettre une proposition dans la file d'attente.
     */
    public function pending(
        CorpusSubmission $corpusSubmission
    ): RedirectResponse {
        if (
            $corpusSubmission->status
            === CorpusSubmission::STATUS_IMPORTED
        ) {
            return redirect()
                ->route(
                    'corpus-submissions.show',
                    $corpusSubmission
                )
                ->with(
                    'warning',
                    'Cette proposition est déjà importée dans le corpus officiel.'
                );
        }

        DB::transaction(function () use ($corpusSubmission) {
            $corpusSubmission->update([
                'status' =>
                    CorpusSubmission::STATUS_PENDING,
                'validated_by' =>
                    null,
                'validated_at' =>
                    null,
                'rejection_reason' =>
                    null,
            ]);
        });

        return redirect()
            ->route(
                'corpus-submissions.show',
                $corpusSubmission
            )
            ->with(
                'success',
                'La proposition a été remise en attente de validation.'
            );
    }

    /**
     * Importer une proposition validée dans le corpus officiel.
     */
    public function import(
        CorpusSubmission $corpusSubmission
    ): RedirectResponse {
        try {
            $entry =
                $this->importService->import(
                    $corpusSubmission,
                    auth()->id()
                );

            return redirect()
                ->route(
                    'corpus-submissions.show',
                    $corpusSubmission
                )
                ->with(
                    'success',
                    'La proposition a été importée avec succès dans le corpus officiel. Entrée #' . $entry->id . '.'
                );
        } catch (DomainException $exception) {
            return redirect()
                ->route(
                    'corpus-submissions.show',
                    $corpusSubmission
                )
                ->with(
                    'warning',
                    $exception->getMessage()
                );
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route(
                    'corpus-submissions.show',
                    $corpusSubmission
                )
                ->with(
                    'warning',
                    'L’import n’a pas pu être effectué en raison d’une erreur technique. Aucune donnée n’a été importée.'
                );
        }
    }
}
