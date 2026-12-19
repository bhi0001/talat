<?php

namespace App\Http\Controllers;

use App\Models\CorpusEntry;
use App\Models\CorpusSource;
use App\Models\EnrichmentBatch;
use App\Models\EnrichmentCandidate;
use App\Services\CorpusPairIdentityService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CorpusEnrichmentController extends Controller
{
    public function __construct(
        private readonly CorpusPairIdentityService $identity
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Tableau de bord du renforcement
    |--------------------------------------------------------------------------
    */
    public function index(): View
    {
        $stats = [
            'sources' => CorpusSource::count(),
            'batches' => EnrichmentBatch::count(),
            'candidates' => EnrichmentCandidate::count(),
            'pending' => EnrichmentCandidate::where('status', 'pending')->count(),
            'validated' => EnrichmentCandidate::where('status', 'validated')->count(),
        ];

        $recentSources = CorpusSource::query()
            ->latest()
            ->take(5)
            ->get();

        $recentBatches = EnrichmentBatch::query()
            ->with('source')
            ->latest()
            ->take(5)
            ->get();

        return view(
            'enrichment.index',
            compact('stats', 'recentSources', 'recentBatches')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Sources documentaires
    |--------------------------------------------------------------------------
    */
    public function sources(): View
    {
        $sources = CorpusSource::query()
            ->withCount('batches')
            ->latest()
            ->paginate(20);

        return view(
            'enrichment.sources',
            compact('sources')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Enregistrement d'une nouvelle source
    |--------------------------------------------------------------------------
    */
    public function storeSource(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'source_type' => ['required', 'string', 'max:100'],
            'language' => ['required', 'string', 'max:100'],
            'domain' => ['nullable', 'string', 'max:100'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'source_url' => ['nullable', 'url', 'max:2000'],
            'license_name' => ['nullable', 'string', 'max:255'],
            'license_url' => ['nullable', 'url', 'max:2000'],
            'license_notes' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
        ]);

        $validated['redistribution_allowed'] =
            $request->boolean('redistribution_allowed');

        $validated['status'] = 'active';
        $validated['created_by'] = auth()->id();

        CorpusSource::create($validated);

        return back()->with(
            'success',
            'La source a été enregistrée avec succès.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Page d'import manuel
    |--------------------------------------------------------------------------
    */
    public function import(): View
    {
        $sources = CorpusSource::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view(
            'enrichment.import',
            compact('sources')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Import manuel d'un candidat
    |--------------------------------------------------------------------------
    */
    public function storeImport(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'corpus_source_id' => [
                'required',
                'integer',
                'exists:corpus_sources,id',
            ],
            'batch_name' => [
                'required',
                'string',
                'max:255',
            ],
            'ar_td_latin' => [
                'required',
                'string',
            ],
            'fr' => [
                'required',
                'string',
            ],
            'domain' => [
                'nullable',
                'string',
                'max:100',
            ],
            'register' => [
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        $sourceText = $this->cleanStoredText(
            $validated['ar_td_latin']
        );

        $targetText = $this->cleanStoredText(
            $validated['fr']
        );

        [$sourceWords, $targetWords, $lengthCategory] =
            $this->languageMetrics(
                $sourceText,
                $targetText
            );

        $isDuplicate =
            $this->identity->exists(
                $sourceText,
                $targetText
            )
            || $this->candidateIdentityExists(
                $sourceText,
                $targetText
            );

        [$qualityScore, $issues, $suggestions] =
            $this->qualityAssessment(
                $sourceWords,
                $targetWords,
                $isDuplicate,
                true
            );

        $batch = EnrichmentBatch::create([
            'corpus_source_id' => $validated['corpus_source_id'],
            'name' => $validated['batch_name'],
            'import_type' => 'manual',
            'total_rows' => 1,
            'accepted_rows' => $isDuplicate ? 0 : 1,
            'duplicate_rows' => $isDuplicate ? 1 : 0,
            'rejected_rows' => 0,
            'status' => 'completed',
            'created_by' => auth()->id(),
            'imported_at' => now(),
        ]);

        $batch->load('source');

        EnrichmentCandidate::create([
            'enrichment_batch_id' => $batch->id,
            'ar_td_latin' => $sourceText,
            'fr' => $targetText,
            'domain' =>
                $validated['domain']
                ?? $batch->source?->domain
                ?? 'non_classe',
            'register' =>
                $validated['register']
                ?? 'general',
            'source_words' => $sourceWords,
            'target_words' => $targetWords,
            'quality_score' => $qualityScore,
            'is_duplicate' => $isDuplicate,
            'length_category' => $lengthCategory,
            'issues' => $issues,
            'suggestions' => $suggestions,
            'status' => $isDuplicate
                ? 'duplicate'
                : 'pending',
        ]);

        return redirect()
            ->route('enrichment.candidates')
            ->with(
                'success',
                $isDuplicate
                    ? 'La paire a été détectée comme doublon selon la règle canonique KÉLOU.'
                    : 'La nouvelle paire a été ajoutée aux candidats.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Liste des candidats
    |--------------------------------------------------------------------------
    */
    public function candidates(): View
    {
        $candidates = EnrichmentCandidate::query()
            ->with('batch.source')
            ->latest()
            ->paginate(25);

        return view(
            'enrichment.candidates',
            compact('candidates')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Validation d'un candidat
    |--------------------------------------------------------------------------
    */
    public function validateCandidate(
        EnrichmentCandidate $candidate
    ): RedirectResponse {
        if ($candidate->status === 'validated') {
            return back()->with(
                'error',
                'Cette paire a déjà été validée.'
            );
        }

        if ($candidate->status === 'rejected') {
            return back()->with(
                'error',
                'Cette paire a déjà été rejetée.'
            );
        }

        $existing = $this->identity->findExisting(
            (string) $candidate->ar_td_latin,
            (string) $candidate->fr
        );

        if ($candidate->is_duplicate || $existing) {
            $candidate->update([
                'is_duplicate' => true,
                'status' => 'duplicate',
                'corpus_entry_id' => $existing?->id,
            ]);

            return back()->with(
                'error',
                $existing
                    ? 'Cette paire existe déjà dans le corpus KÉLOU (entrée #'
                        . $existing->id
                        . ') et ne peut pas être intégrée une seconde fois.'
                    : 'Cette paire est déjà signalée comme doublon.'
            );
        }

        $candidate->load('batch.source');

        try {
            $entry = CorpusEntry::create([
                'external_id' => null,
                'idx' => null,
                'ar_td_latin' => $candidate->ar_td_latin,
                'fr' => $candidate->fr,
                'status' => 'validated',
                'domain' => $candidate->domain ?? 'non_classe',
                'register' => $candidate->register ?? 'general',
                'quality_score' => $candidate->quality_score,
                'issues' => $candidate->issues ?? [],
                'suggestions' => $candidate->suggestions ?? [],
                'source' =>
                    $candidate->batch?->source?->name
                    ?? 'enrichment',
                'source_type' => 'enrichment',
                'created_by' => auth()->id(),
                'validated_by' => auth()->id(),
                'validated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException $e) {
            /*
             * Protection contre une course concurrente :
             * même si une autre requête insère la paire entre
             * notre contrôle et l'écriture, UNIQUE(pair_hash)
             * reste l'autorité finale.
             */
            $existing = $this->identity->findExisting(
                (string) $candidate->ar_td_latin,
                (string) $candidate->fr
            );

            $candidate->update([
                'is_duplicate' => true,
                'status' => 'duplicate',
                'corpus_entry_id' => $existing?->id,
            ]);

            return back()->with(
                'error',
                'La paire a été refusée car elle existe déjà dans le corpus KÉLOU.'
            );
        }

        $candidate->update([
            'status' => 'validated',
            'validated_by' => auth()->id(),
            'validated_at' => now(),
            'corpus_entry_id' => $entry->id,
        ]);

        return back()->with(
            'success',
            'La paire a été validée et intégrée au corpus KÉLOU.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Rejet d'un candidat
    |--------------------------------------------------------------------------
    */
    public function rejectCandidate(
        Request $request,
        EnrichmentCandidate $candidate
    ): RedirectResponse {
        if ($candidate->status === 'validated') {
            return back()->with(
                'error',
                'Une paire déjà intégrée au corpus ne peut pas être rejetée depuis cet écran.'
            );
        }

        $validated = $request->validate([
            'comment' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        $issues = $candidate->issues ?? [];

        $issues[] = [
            'code' => 'REJECTED_BY_REVIEWER',
            'message' => $validated['comment'],
        ];

        $candidate->update([
            'status' => 'rejected',
            'issues' => $issues,
            'validated_by' => auth()->id(),
            'validated_at' => now(),
        ]);

        return back()->with(
            'success',
            'Le candidat a été rejeté.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Formulaire d'import CSV d'enrichissement
    |--------------------------------------------------------------------------
    */
    public function csvImportForm(): View
    {
        $sources = CorpusSource::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view(
            'enrichment.import-csv',
            compact('sources')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Import CSV d'enrichissement
    |--------------------------------------------------------------------------
    */
    public function storeCsvImport(
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'corpus_source_id' => [
                'required',
                'integer',
                'exists:corpus_sources,id',
            ],
            'batch_name' => [
                'required',
                'string',
                'max:255',
            ],
            'file' => [
                'required',
                'file',
                'mimes:csv,txt',
                'max:10240',
            ],
        ]);

        $source = CorpusSource::findOrFail(
            $validated['corpus_source_id']
        );

        $batch = EnrichmentBatch::create([
            'corpus_source_id' => $source->id,
            'name' => $validated['batch_name'],
            'import_type' => 'csv',
            'filename' =>
                $request->file('file')->getClientOriginalName(),
            'total_rows' => 0,
            'accepted_rows' => 0,
            'duplicate_rows' => 0,
            'rejected_rows' => 0,
            'status' => 'processing',
            'created_by' => auth()->id(),
            'imported_at' => now(),
        ]);

        $handle = fopen(
            $request->file('file')->getRealPath(),
            'r'
        );

        if (! $handle) {
            $batch->update([
                'status' => 'failed',
            ]);

            return back()->with(
                'error',
                'Impossible de lire le fichier CSV.'
            );
        }

        $header = fgetcsv($handle);

        if (! $header) {
            fclose($handle);

            $batch->update([
                'status' => 'failed',
            ]);

            return back()->with(
                'error',
                'Le fichier CSV est vide.'
            );
        }

        $header[0] = preg_replace(
            '/^\xEF\xBB\xBF/',
            '',
            (string) $header[0]
        ) ?? $header[0];

        $header = array_map(
            fn ($value) => trim((string) $value),
            $header
        );

        foreach (
            ['ar_td_latin', 'fr']
            as $requiredColumn
        ) {
            if (! in_array(
                $requiredColumn,
                $header,
                true
            )) {
                fclose($handle);

                $batch->update([
                    'status' => 'failed',
                ]);

                return back()->with(
                    'error',
                    "La colonne obligatoire {$requiredColumn} est absente."
                );
            }
        }

        /*
         * Les hashes existants sont chargés une seule fois.
         * Cela évite une requête SQL par ligne et détecte également
         * les doublons internes au fichier courant.
         */
        $knownHashes = [];

        CorpusEntry::query()
            ->whereNotNull('pair_hash')
            ->select(['id', 'pair_hash'])
            ->orderBy('id')
            ->chunkById(
                1000,
                function ($entries) use (&$knownHashes) {
                    foreach ($entries as $entry) {
                        $knownHashes[(string) $entry->pair_hash] = true;
                    }
                }
            );

        EnrichmentCandidate::query()
            ->select([
                'id',
                'ar_td_latin',
                'fr',
            ])
            ->orderBy('id')
            ->chunkById(
                1000,
                function ($entries) use (&$knownHashes) {
                    foreach ($entries as $entry) {
                        $knownHashes[
                            $this->identity->hash(
                                (string) $entry->ar_td_latin,
                                (string) $entry->fr
                            )
                        ] = true;
                    }
                }
            );

        $total = 0;
        $accepted = 0;
        $duplicates = 0;
        $rejected = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $total++;

            if (count($row) !== count($header)) {
                $rejected++;
                continue;
            }

            $data = array_combine(
                $header,
                $row
            );

            if (! $data) {
                $rejected++;
                continue;
            }

            $sourceText = $this->cleanStoredText(
                $data['ar_td_latin'] ?? ''
            );

            $targetText = $this->cleanStoredText(
                $data['fr'] ?? ''
            );

            if (
                $sourceText === ''
                || $targetText === ''
                || ! mb_check_encoding($sourceText, 'UTF-8')
                || ! mb_check_encoding($targetText, 'UTF-8')
            ) {
                $rejected++;
                continue;
            }

            $pairHash = $this->identity->hash(
                $sourceText,
                $targetText
            );

            $isDuplicate =
                isset($knownHashes[$pairHash]);

            /*
             * Réserver immédiatement le hash évite qu'une deuxième
             * occurrence de la même paire, plus loin dans le même CSV,
             * soit considérée comme nouvelle.
             */
            $knownHashes[$pairHash] = true;

            [$sourceWords, $targetWords, $lengthCategory] =
                $this->languageMetrics(
                    $sourceText,
                    $targetText
                );

            [$qualityScore, $issues, $suggestions] =
                $this->qualityAssessment(
                    $sourceWords,
                    $targetWords,
                    $isDuplicate,
                    false
                );

            EnrichmentCandidate::create([
                'enrichment_batch_id' => $batch->id,
                'external_reference' =>
                    $data['external_reference'] ?? null,
                'ar_td_latin' => $sourceText,
                'fr' => $targetText,
                'domain' =>
                    ($data['domain'] ?? null)
                    ?: ($source->domain ?? 'non_classe'),
                'register' =>
                    ($data['register'] ?? null)
                    ?: 'general',
                'source_words' => $sourceWords,
                'target_words' => $targetWords,
                'quality_score' => $qualityScore,
                'is_duplicate' => $isDuplicate,
                'length_category' => $lengthCategory,
                'issues' => $issues,
                'suggestions' => $suggestions,
                'status' => $isDuplicate
                    ? 'duplicate'
                    : 'pending',
            ]);

            if ($isDuplicate) {
                $duplicates++;
            } else {
                $accepted++;
            }
        }

        fclose($handle);

        $batch->update([
            'total_rows' => $total,
            'accepted_rows' => $accepted,
            'duplicate_rows' => $duplicates,
            'rejected_rows' => $rejected,
            'status' => 'completed',
        ]);

        return redirect()
            ->route('enrichment.candidates')
            ->with(
                'success',
                "Import terminé : {$accepted} candidat(s), "
                . "{$duplicates} doublon(s), "
                . "{$rejected} ligne(s) rejetée(s)."
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Validation en masse des candidats
    |--------------------------------------------------------------------------
    */
    public function bulkValidateCandidates(
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'candidate_ids' => [
                'required',
                'array',
                'min:1',
            ],
            'candidate_ids.*' => [
                'integer',
                'exists:enrichment_candidates,id',
            ],
        ]);

        $candidates = EnrichmentCandidate::query()
            ->with('batch.source')
            ->whereIn(
                'id',
                $validated['candidate_ids']
            )
            ->get();

        $validatedCount = 0;
        $skippedCount = 0;

        foreach ($candidates as $candidate) {
            if (
                $candidate->status === 'validated'
                || $candidate->status === 'rejected'
                || $candidate->is_duplicate
            ) {
                $skippedCount++;
                continue;
            }

            $existing = $this->identity->findExisting(
                (string) $candidate->ar_td_latin,
                (string) $candidate->fr
            );

            if ($existing) {
                $candidate->update([
                    'is_duplicate' => true,
                    'status' => 'duplicate',
                    'corpus_entry_id' => $existing->id,
                ]);

                $skippedCount++;
                continue;
            }

            try {
                $entry = CorpusEntry::create([
                    'external_id' => null,
                    'idx' => null,
                    'ar_td_latin' => $candidate->ar_td_latin,
                    'fr' => $candidate->fr,
                    'status' => 'validated',
                    'domain' =>
                        $candidate->domain
                        ?? 'non_classe',
                    'register' =>
                        $candidate->register
                        ?? 'general',
                    'quality_score' =>
                        $candidate->quality_score,
                    'issues' =>
                        $candidate->issues
                        ?? [],
                    'suggestions' =>
                        $candidate->suggestions
                        ?? [],
                    'source' =>
                        $candidate->batch?->source?->name
                        ?? 'enrichment',
                    'source_type' => 'enrichment',
                    'created_by' => auth()->id(),
                    'validated_by' => auth()->id(),
                    'validated_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException $e) {
                $existing = $this->identity->findExisting(
                    (string) $candidate->ar_td_latin,
                    (string) $candidate->fr
                );

                $candidate->update([
                    'is_duplicate' => true,
                    'status' => 'duplicate',
                    'corpus_entry_id' => $existing?->id,
                ]);

                $skippedCount++;
                continue;
            }

            $candidate->update([
                'status' => 'validated',
                'validated_by' => auth()->id(),
                'validated_at' => now(),
                'corpus_entry_id' => $entry->id,
            ]);

            $validatedCount++;
        }

        return back()->with(
            'success',
            "{$validatedCount} candidat(s) validé(s), "
            . "{$skippedCount} ignoré(s)."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Rejet en masse des candidats
    |--------------------------------------------------------------------------
    */
    public function bulkRejectCandidates(
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'candidate_ids' => [
                'required',
                'array',
                'min:1',
            ],
            'candidate_ids.*' => [
                'integer',
                'exists:enrichment_candidates,id',
            ],
            'comment' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        $candidates = EnrichmentCandidate::query()
            ->whereIn(
                'id',
                $validated['candidate_ids']
            )
            ->get();

        $count = 0;

        foreach ($candidates as $candidate) {
            if ($candidate->status === 'validated') {
                continue;
            }

            $issues = $candidate->issues ?? [];

            $issues[] = [
                'code' => 'BULK_REJECTED',
                'message' => $validated['comment'],
            ];

            $candidate->update([
                'status' => 'rejected',
                'issues' => $issues,
                'validated_by' => auth()->id(),
                'validated_at' => now(),
            ]);

            $count++;
        }

        return back()->with(
            'success',
            "{$count} candidat(s) rejeté(s)."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Remise en attente en masse
    |--------------------------------------------------------------------------
    */
    public function bulkPendingCandidates(
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'candidate_ids' => [
                'required',
                'array',
                'min:1',
            ],
            'candidate_ids.*' => [
                'integer',
                'exists:enrichment_candidates,id',
            ],
        ]);

        $count = EnrichmentCandidate::query()
            ->whereIn(
                'id',
                $validated['candidate_ids']
            )
            ->where('status', '!=', 'validated')
            ->where('is_duplicate', false)
            ->update([
                'status' => 'pending',
                'validated_by' => null,
                'validated_at' => null,
            ]);

        return back()->with(
            'success',
            "{$count} candidat(s) remis en attente."
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Page d'enrichissement vocal
    |--------------------------------------------------------------------------
    */
    public function voice(): View
    {
        $sources = CorpusSource::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view(
            'enrichment.voice',
            compact('sources')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Enregistrement d'une paire issue du flux vocal
    |--------------------------------------------------------------------------
    */
    public function storeVoice(
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'corpus_source_id' => [
                'required',
                'integer',
                'exists:corpus_sources,id',
            ],
            'batch_name' => [
                'required',
                'string',
                'max:255',
            ],
            'ar_td_latin' => [
                'required',
                'string',
            ],
            'fr' => [
                'required',
                'string',
            ],
            'domain' => [
                'nullable',
                'string',
                'max:100',
            ],
            'register' => [
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        $source = CorpusSource::findOrFail(
            $validated['corpus_source_id']
        );

        $sourceText = $this->cleanStoredText(
            $validated['ar_td_latin']
        );

        $targetText = $this->cleanStoredText(
            $validated['fr']
        );

        [$sourceWords, $targetWords, $lengthCategory] =
            $this->languageMetrics(
                $sourceText,
                $targetText
            );

        $isDuplicate =
            $this->identity->exists(
                $sourceText,
                $targetText
            )
            || $this->candidateIdentityExists(
                $sourceText,
                $targetText
            );

        [$qualityScore, $issues, $suggestions] =
            $this->qualityAssessment(
                $sourceWords,
                $targetWords,
                $isDuplicate,
                false
            );

        $batch = EnrichmentBatch::create([
            'corpus_source_id' => $source->id,
            'name' => $validated['batch_name'],
            'import_type' => 'voice',
            'total_rows' => 1,
            'accepted_rows' => $isDuplicate ? 0 : 1,
            'duplicate_rows' => $isDuplicate ? 1 : 0,
            'rejected_rows' => 0,
            'status' => 'completed',
            'created_by' => auth()->id(),
            'imported_at' => now(),
        ]);

        EnrichmentCandidate::create([
            'enrichment_batch_id' => $batch->id,
            'ar_td_latin' => $sourceText,
            'fr' => $targetText,
            'domain' =>
                $validated['domain']
                ?? $source->domain
                ?? 'non_classe',
            'register' =>
                $validated['register']
                ?? 'general',
            'source_words' => $sourceWords,
            'target_words' => $targetWords,
            'quality_score' => $qualityScore,
            'is_duplicate' => $isDuplicate,
            'length_category' => $lengthCategory,
            'issues' => $issues,
            'suggestions' => $suggestions,
            'status' => $isDuplicate
                ? 'duplicate'
                : 'pending',
        ]);

        return redirect()
            ->route('enrichment.candidates')
            ->with(
                'success',
                $isDuplicate
                    ? 'La paire vocale a été détectée comme doublon selon la règle canonique KÉLOU.'
                    : 'La paire vocale a été ajoutée aux candidats.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers internes
    |--------------------------------------------------------------------------
    */

    /**
     * Nettoyage léger du texte réellement stocké.
     *
     * La règle d'identité reste centralisée dans
     * CorpusPairIdentityService.
     */
    private function cleanStoredText(
        ?string $value
    ): string {
        $value = trim((string) $value);

        return preg_replace(
            '/\s+/u',
            ' ',
            $value
        ) ?? $value;
    }

    /**
     * Calcule le nombre de mots et la catégorie de longueur.
     */
    private function languageMetrics(
        string $sourceText,
        string $targetText
    ): array {
        $sourceParts = preg_split(
            '/\s+/u',
            $sourceText,
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        $targetParts = preg_split(
            '/\s+/u',
            $targetText,
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        $sourceWords = is_array($sourceParts)
            ? count($sourceParts)
            : 0;

        $targetWords = is_array($targetParts)
            ? count($targetParts)
            : 0;

        $referenceLength = max(
            $sourceWords,
            $targetWords
        );

        $lengthCategory = match (true) {
            $referenceLength <= 4 => 'short',
            $referenceLength <= 7 => 'acceptable',
            $referenceLength <= 15 => 'recommended',
            $referenceLength <= 25 => 'rich',
            $referenceLength <= 40 => 'long',
            default => 'very_long',
        };

        return [
            $sourceWords,
            $targetWords,
            $lengthCategory,
        ];
    }

    /**
     * Calcule le score qualité et les recommandations.
     */
    private function qualityAssessment(
        int $sourceWords,
        int $targetWords,
        bool $isDuplicate,
        bool $rewardRecommendedLength
    ): array {
        $qualityScore = 100;
        $issues = [];
        $suggestions = [];

        if ($sourceWords <= 4) {
            $qualityScore -= 10;

            $suggestions[] =
                'La source est courte : une version plus contextuelle est recommandée.';
        }

        if ($targetWords <= 4) {
            $qualityScore -= 10;

            $suggestions[] =
                'La traduction française est courte.';
        }

        $referenceLength = max(
            $sourceWords,
            $targetWords
        );

        if (
            $rewardRecommendedLength
            && $referenceLength >= 8
            && $referenceLength <= 15
        ) {
            $suggestions[] =
                'Longueur recommandée pour le renforcement du corpus KÉLOU.';
        }

        if ($referenceLength > 40) {
            $qualityScore -= 10;

            $suggestions[] =
                'Phrase très longue : vérifier si une segmentation est nécessaire.';
        }

        if ($isDuplicate) {
            $qualityScore -= 50;

            $issues[] =
                'Cette paire existe déjà dans le corpus ou parmi les candidats selon la normalisation KÉLOU.';
        }

        $qualityScore = max(
            0,
            min(
                100,
                $qualityScore
            )
        );

        return [
            $qualityScore,
            $issues,
            $suggestions,
        ];
    }

    /**
     * Recherche une paire équivalente parmi les candidats.
     *
     * La table enrichment_candidates ne possède pas encore
     * de pair_hash. On applique donc exactement la même règle
     * d'identité via le service central.
     *
     * Si le volume d'enrichissement devient très important,
     * l'étape suivante pourra consister à ajouter pair_hash à
     * enrichment_candidates également.
     */
    private function candidateIdentityExists(
        string $sourceText,
        string $targetText,
        ?int $ignoreId = null
    ): bool {
        $wantedHash = $this->identity->hash(
            $sourceText,
            $targetText
        );

        $found = false;

        EnrichmentCandidate::query()
            ->when(
                $ignoreId !== null,
                fn ($query) =>
                    $query->where('id', '!=', $ignoreId)
            )
            ->select([
                'id',
                'ar_td_latin',
                'fr',
            ])
            ->orderBy('id')
            ->chunkById(
                1000,
                function ($entries) use (
                    &$found,
                    $wantedHash
                ) {
                    if ($found) {
                        return;
                    }

                    foreach ($entries as $entry) {
                        $candidateHash =
                            $this->identity->hash(
                                (string) $entry->ar_td_latin,
                                (string) $entry->fr
                            );

                        if (
                            hash_equals(
                                $wantedHash,
                                $candidateHash
                            )
                        ) {
                            $found = true;
                            return;
                        }
                    }
                }
            );

        return $found;
    }
}