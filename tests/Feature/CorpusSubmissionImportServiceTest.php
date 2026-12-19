<?php

namespace Tests\Feature;

use App\Models\CorpusEntry;
use App\Models\CorpusSubmission;
use App\Models\User;
use App\Services\CorpusSubmissionImportService;
use App\Services\CorpusSubmissionService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CorpusSubmissionImportServiceTest extends TestCase
{
    use RefreshDatabase;

    private function submissionService(): CorpusSubmissionService
    {
        return app(CorpusSubmissionService::class);
    }

    private function importService(): CorpusSubmissionImportService
    {
        return app(CorpusSubmissionImportService::class);
    }

    private function createUser(): User
    {
        return User::factory()->create([
            'email_verified_at' => now(),
        ]);
    }

    private function createSubmission(
        array $overrides = []
    ): CorpusSubmission {
        return $this->submissionService()->create(
            array_merge(
                [
                    'source' => 'kelou import test',
                    'target_fr' => 'traductionimport test',
                    'source_origin' => 'Collecte humaine',
                    'reference_origin' => 'Validation humaine',
                    'status' => 'validated',
                    'eligible_for_training' =>true,
                    'is_independent_evaluation' => false,
                ],
                $overrides
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Import nominal
    |--------------------------------------------------------------------------
    */

    public function test_validated_submission_can_be_imported(): void
    {
        $user = $this->createUser();

        $submission = $this->createSubmission([
            'source' => 'kalima jadida',
            'target_fr' => 'nouvelle expression',
            'created_by' => $user->id,
            'validated_by' => $user->id,
            'validated_at' => now(),
        ]);

        $entry = $this->importService()->import(
            $submission,
            $user->id
        );

        $this->assertInstanceOf(
            CorpusEntry::class,
            $entry
        );

        $this->assertDatabaseHas(
            'corpus_entries',
            [
                'id' => $entry->id,
                'ar_td_latin' => 'kalima jadida',
                'fr' => 'nouvelle expression',
                'status' => CorpusEntry::STATUS_VALIDATED,
                'source_type' => 'corpus_submission',
            ]
        );

        $this->assertNotNull(
            $entry->pair_hash
        );

        $this->assertSame(
            64,
            strlen($entry->pair_hash)
        );

        $submission->refresh();

        $this->assertSame(
            'imported',
            $submission->status
        );

        /*
         * Garantie de traçabilité :
         * toute soumission importée doit porter la même identité
         * canonique que l'entrée créée dans le corpus officiel.
         */
        $this->assertNotNull(
            $submission->pair_hash
        );

        $this->assertSame(
            $entry->pair_hash,
            $submission->pair_hash
        );

        /*
         * Toute intégration réussie doit êtrehorodatée.
         */
        $this->assertNotNull(
            $submission->imported_at
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Conservation des métadonnées
    |--------------------------------------------------------------------------
    */

    public function test_import_preserves_scientific_metadata(): void
    {
        $user = $this->createUser();

        $submission = $this->createSubmission([
            'source' => 'matal metadata',
            'target_fr' => 'exemple métadonnées',
            'domain' => 'conversation',
            'register' => 'oral',
            'source_origin' => 'Collecte terrain',
            'created_by' => $user->id,
            'validated_by' => $user->id,
            'validated_at' => now(),
        ]);

        $entry = $this->importService()->import(
            $submission,
            $user->id
        );

        $this->assertSame(
            'conversation',
            $entry->domain
        );

        $this->assertSame(
            'oral',
            $entry->register
        );

        $this->assertSame(
            'Collecte terrain',
            $entry->source
        );

        $this->assertSame(
            'corpus_submission',
            $entry->source_type
        );

        $this->assertSame(
            $user->id,
            $entry->created_by
        );

        $this->assertSame(
            $user->id,
            $entry->validated_by
        );

        $this->assertNotNull(
            $entry->validated_at
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Valeurs par défaut
    |--------------------------------------------------------------------------
    */

    public function test_import_uses_default_domain_and_register_when_missing(): void
    {
        $submission = $this->createSubmission([
            'source' => 'default metadata',
            'target_fr' => 'métadonnées par défaut',
            'domain' => null,
            'register' => null,
        ]);

        $entry = $this->importService()->import(
            $submission
        );

        $this->assertSame(
            'non_classe',
            $entry->domain
        );

        $this->assertSame(
            'general',
            $entry->register
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Pending interdit
    |--------------------------------------------------------------------------
    */

    public function test_pending_submission_cannot_be_imported(): void
    {
        $submission = $this->createSubmission([
            'source' => 'pending source',
            'target_fr' => 'pending traduction',
            'status' => 'pending',
        ]);

        $this->expectException(
            DomainException::class
        );

        $this->importService()->import(
            $submission
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Rejected interdit
    |--------------------------------------------------------------------------
    */

    public function test_rejected_submission_cannot_be_imported(): void
    {
        $submission = $this->createSubmission([
            'source' => 'rejected source',
            'target_fr' => 'traduction rejetée',
            'status' => 'rejected',
        ]);

        $this->expectException(
            DomainException::class
        );

        $this->importService()->import(
            $submission
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Donnée non éligible interdite
    |--------------------------------------------------------------------------
    */

    public function test_non_training_eligible_submission_cannot_be_imported(): void
    {
        $submission = $this->createSubmission([
            'source' => 'non eligible source',
            'target_fr' => 'non éligible',
            'eligible_for_training' => false,
        ]);

        $this->expectException(
            DomainException::class
        );

        $this->importService()->import(
            $submission
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Évaluation indépendante interdite
    |--------------------------------------------------------------------------
    */

    public function test_independent_evaluation_cannot_be_imported(): void
    {
        $submission = $this->createSubmission([
            'source' => 'evaluation independante',
            'target_fr' => 'évaluation indépendante',
            'is_independent_evaluation' => true,

            /*
             * Le service CorpusSubmissionService force normalement
             * eligible_for_training à false. Nous testons néanmoins
             * explicitement cette protection au niveau import.
             */
            'eligible_for_training' => true,
        ]);

        $this->expectException(
            DomainException::class
        );

        $this->importService()->import(
            $submission
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Doublon signalé interdit
    |--------------------------------------------------------------------------
    */

    public function test_flagged_exact_duplicate_cannot_be_imported(): void
    {
        $submission = $this->createSubmission([
            'source' => 'duplicate flag',
            'target_fr' => 'doublon signalé',
        ]);

        DB::table('corpus_submissions')
            ->where('id', $submission->id)
            ->update([
                'duplicate_exact' => true,
            ]);

        $submission->refresh();

        $this->expectException(
            DomainException::class
        );

        $this->importService()->import(
            $submission
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Conflit non résolu interdit
    |--------------------------------------------------------------------------
    */

    public function test_source_conflict_cannot_be_imported(): void
    {
        $submission = $this->createSubmission([
            'source' => 'conflict import',
            'target_fr' => 'traduction conflictuelle',
        ]);

        DB::table('corpus_submissions')
            ->where('id', $submission->id)
            ->update([
                'source_conflict' => true,
            ]);

        $submission->refresh();

        $this->expectException(
            DomainException::class
        );

        $this->importService()->import(
            $submission
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Protection contre un doublon déjà présent dans le corpus
    |--------------------------------------------------------------------------
    */

    public function test_existing_official_pair_cannot_be_imported_again(): void
    {
        CorpusEntry::create([
            'ar_td_latin' => 'pair deja presente',
            'fr' => 'paire déjà présente',
            'status' => CorpusEntry::STATUS_VALIDATED,
            'domain' => 'non_classe',
            'register' => 'general',
        ]);

        $submission = $this->createSubmission([
            'source' => 'pair deja presente',
            'target_fr' => 'paire déjà présente',
        ]);

        /*
         * On neutralise volontairement le flag provenant du staging.
         * Le but est de vérifier que le service d'import effectue
         * lui-même une seconde vérification contre corpus_entries.
         */
        DB::table('corpus_submissions')
            ->where('id', $submission->id)
            ->update([
                'duplicate_exact' => false,
            ]);

        $submission->refresh();

        $this->expectException(
            DomainException::class
        );

        $this->importService()->import(
            $submission
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Réimport interdit
    |--------------------------------------------------------------------------
    */

    public function test_imported_submission_cannot_be_imported_twice(): void
    {
        $submission = $this->createSubmission([
            'source' => 'import unique',
            'target_fr' => 'importation unique',
        ]);

        $this->importService()->import(
            $submission
        );

        $submission->refresh();

        $this->assertSame(
            'imported',
            $submission->status
        );

        $this->assertNotNull(
            $submission->imported_at
        );

        $this->expectException(
            DomainException::class
        );

        $this->importService()->import(
            $submission
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Atomicité
    |--------------------------------------------------------------------------
    */

    public function test_failed_import_does_not_mark_submission_as_imported(): void
    {
        CorpusEntry::create([
            'ar_td_latin' => 'atomic source',
            'fr' => 'test atomique',
            'status' => CorpusEntry::STATUS_VALIDATED,
            'domain' => 'non_classe',
            'register' => 'general',
        ]);

        $submission = $this->createSubmission([
            'source' => 'atomic source',
            'target_fr' => 'test atomique',
        ]);

        DB::table('corpus_submissions')
            ->where('id', $submission->id)
            ->update([
                'duplicate_exact' => false,
            ]);

        $submission->refresh();

        try {
            $this->importService()->import(
                $submission
            );

            $this->fail(
                'Une DomainException était attendue.'
            );
        } catch (DomainException) {
            // Comportement attendu.
        }

        $submission->refresh();

        $this->assertSame(
            'validated',
            $submission->status
        );

        $this->assertDatabaseCount(
            'corpus_entries',
            1
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Variantes linguistiques acceptées
    |--------------------------------------------------------------------------
    */

    public function test_accepted_variant_with_complete_trace_can_be_imported(): void
    {
        $user = $this->createUser();

        $this->createSubmission([
            'source' => 'terme polysémique',
            'target_fr' => 'premier sens',
        ]);

        $submission = $this->createSubmission([
            'source' => 'terme polysémique',
            'target_fr' => 'deuxième sens',
            'status' => CorpusSubmission::STATUS_PENDING,
        ]);

        $submission = $this->submissionService()->acceptConflictAsVariant(
            $submission,
            $user->id,
            'Variante légitime confirmée par validation humaine.'
        );

        $submission->forceFill([
            'status' => CorpusSubmission::STATUS_VALIDATED,
            'validated_by' => $user->id,
            'validated_at' => now(),
        ])->save();

        $submission->refresh();

        $entry = $this->importService()->import(
            $submission,
            $user->id
        );

        $this->assertInstanceOf(CorpusEntry::class, $entry);
        $this->assertSame('terme polysémique', $entry->ar_td_latin);
        $this->assertSame('deuxième sens', $entry->fr);

        $submission->refresh();

        $this->assertTrue($submission->source_conflict);
        $this->assertSame(
            CorpusSubmission::CONFLICT_ACCEPTED_VARIANT,
            $submission->conflict_resolution
        );
        $this->assertNotNull($submission->conflict_resolution_reason);
        $this->assertSame($user->id, $submission->conflict_resolved_by);
        $this->assertNotNull($submission->conflict_resolved_at);
        $this->assertSame(
            CorpusSubmission::STATUS_IMPORTED,
            $submission->status
        );
        $this->assertNotNull($submission->imported_at);
        $this->assertSame($entry->pair_hash, $submission->pair_hash);
    }

    public function test_accepted_variant_without_reason_cannot_be_imported(): void
    {
        $user = $this->createUser();
        $submission = $this->createSubmission([
            'source' => 'variante sans motif',
            'target_fr' => 'traduction proposée',
        ]);

        DB::table('corpus_submissions')->where('id', $submission->id)->update([
            'source_conflict' => true,
            'conflict_resolution' => CorpusSubmission::CONFLICT_ACCEPTED_VARIANT,
            'conflict_resolution_reason' => null,
            'conflict_resolved_by' => $user->id,
            'conflict_resolved_at' => now(),
        ]);

        $submission->refresh();
        $this->expectException(DomainException::class);
        $this->importService()->import($submission, $user->id);
    }

    public function test_accepted_variant_without_resolver_cannot_be_imported(): void
    {
        $submission = $this->createSubmission([
            'source' => 'variante sans expert',
            'target_fr' => 'traduction proposée',
        ]);

        DB::table('corpus_submissions')->where('id', $submission->id)->update([
            'source_conflict' => true,
            'conflict_resolution' => CorpusSubmission::CONFLICT_ACCEPTED_VARIANT,
            'conflict_resolution_reason' => 'Variante linguistique justifiée.',
            'conflict_resolved_by' => null,
            'conflict_resolved_at' => now(),
        ]);

        $submission->refresh();
        $this->expectException(DomainException::class);
        $this->importService()->import($submission);
    }

    public function test_accepted_variant_without_resolution_date_cannot_be_imported(): void
    {
        $user = $this->createUser();
        $submission = $this->createSubmission([
            'source' => 'variante sans date',
            'target_fr' => 'traduction proposée',
        ]);

        DB::table('corpus_submissions')->where('id', $submission->id)->update([
            'source_conflict' => true,
            'conflict_resolution' => CorpusSubmission::CONFLICT_ACCEPTED_VARIANT,
            'conflict_resolution_reason' => 'Variante linguistique justifiée.',
            'conflict_resolved_by' => $user->id,
            'conflict_resolved_at' => null,
        ]);

        $submission->refresh();
        $this->expectException(DomainException::class);
        $this->importService()->import($submission, $user->id);
    }

    public function test_rejected_conflict_cannot_be_imported_even_with_trace(): void
    {
        $user = $this->createUser();
        $submission = $this->createSubmission([
            'source' => 'conflit explicitement rejeté',
            'target_fr' => 'traduction non retenue',
        ]);

        DB::table('corpus_submissions')->where('id', $submission->id)->update([
            'source_conflict' => true,
            'conflict_resolution' => CorpusSubmission::CONFLICT_REJECTED,
            'conflict_resolution_reason' => 'Cette traduction a été rejetée après expertise.',
            'conflict_resolved_by' => $user->id,
            'conflict_resolved_at' => now(),
        ]);

        $submission->refresh();
        $this->expectException(DomainException::class);
        $this->importService()->import($submission, $user->id);
    }

    public function test_exact_duplicate_remains_blocked_even_if_marked_as_accepted_variant(): void
    {
        $user = $this->createUser();
        $submission = $this->createSubmission([
            'source' => 'doublon accepté artificiellement',
            'target_fr' => 'traduction identique',
        ]);

        DB::table('corpus_submissions')->where('id', $submission->id)->update([
            'duplicate_exact' => true,
            'source_conflict' => true,
            'conflict_resolution' => CorpusSubmission::CONFLICT_ACCEPTED_VARIANT,
            'conflict_resolution_reason' => 'Tentative de contourner la protection doublon.',
            'conflict_resolved_by' => $user->id,
            'conflict_resolved_at' => now(),
        ]);

        $submission->refresh();
        $this->expectException(DomainException::class);
        $this->importService()->import($submission, $user->id);
    }

    public function test_independent_evaluation_remains_blocked_even_if_marked_as_accepted_variant(): void
    {
        $user = $this->createUser();
        $submission = $this->createSubmission([
            'source' => 'benchmark variante protégée',
            'target_fr' => 'référence indépendante',
        ]);

        DB::table('corpus_submissions')->where('id', $submission->id)->update([
            'eligible_for_training' => true,
            'is_independent_evaluation' => true,
            'source_conflict' => true,
            'conflict_resolution' => CorpusSubmission::CONFLICT_ACCEPTED_VARIANT,
            'conflict_resolution_reason' => 'Variante valide mais réservée au benchmark.',
            'conflict_resolved_by' => $user->id,
            'conflict_resolved_at' => now(),
        ]);

        $submission->refresh();
        $this->expectException(DomainException::class);
        $this->importService()->import($submission, $user->id);
    }

    public function test_can_import_returns_true_for_fully_traced_accepted_variant(): void
    {
        $user = $this->createUser();
        $submission = $this->createSubmission([
            'source' => 'variante can import',
            'target_fr' => 'sens secondaire',
        ]);

        DB::table('corpus_submissions')->where('id', $submission->id)->update([
            'source_conflict' => true,
            'conflict_resolution' => CorpusSubmission::CONFLICT_ACCEPTED_VARIANT,
            'conflict_resolution_reason' => 'Sens secondaire confirmé par expertise humaine.',
            'conflict_resolved_by' => $user->id,
            'conflict_resolved_at' => now(),
        ]);

        $submission->refresh();

        $this->assertTrue(
            $this->importService()->canImport($submission)
        );
    }

    public function test_can_import_returns_false_for_unresolved_conflict(): void
    {
        $submission = $this->createSubmission([
            'source' => 'conflit can import',
            'target_fr' => 'traduction en attente',
        ]);

        DB::table('corpus_submissions')->where('id', $submission->id)->update([
            'source_conflict' => true,
            'conflict_resolution' => CorpusSubmission::CONFLICT_UNRESOLVED,
        ]);

        $submission->refresh();

        $this->assertFalse(
            $this->importService()->canImport($submission)
        );
    }

}
