<?php

namespace Tests\Feature;

use App\Models\CorpusSubmission;
use App\Models\User;
use App\Services\CorpusSubmissionService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CorpusSubmissionServiceTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    private function service(): CorpusSubmissionService
    {
        return app(
            CorpusSubmissionService::class
        );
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
        return $this->service()->create(
            array_merge(
                [
                    'source' =>
                        'kelou test source',

                    'target_fr' =>
                        'traduction de test',

                    'source_origin' =>
                        'Collecte humaine',

                    'reference_origin' =>
                        'Validation humaine',

                    'status' =>
                        'pending',

                    'eligible_for_training' =>
                        true,

                    'is_independent_evaluation' =>
                        false,
                ],
                $overrides
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Tests du service métier
    |--------------------------------------------------------------------------
    */

    public function test_it_normalizes_source(): void
    {
        $result =
            $this->service()->normalizeSource(
                '  Ana   MACHIT   Souk  '
            );

        $this->assertSame(
            'ana machit souk',
            $result
        );
    }

    public function test_it_detects_single_word(): void
    {
        $this->assertSame(
            'single_word',
            $this->service()->detectEntryType(
                'nissita'
            )
        );
    }

    public function test_it_detects_short_sentence(): void
    {
        $this->assertSame(
            'short_sentence',
            $this->service()->detectEntryType(
                'ana machit souk'
            )
        );
    }

    public function test_independent_evaluation_is_not_training_eligible(): void
    {
        $prepared =
            $this->service()->prepare([
                'source' =>
                    'exemple independant',

                'target_fr' =>
                    'exemple indépendant',

                'is_independent_evaluation' =>
                    true,

                'eligible_for_training' =>
                    true,
            ]);

        $this->assertTrue(
            $prepared[
                'is_independent_evaluation'
            ]
        );

        $this->assertFalse(
            $prepared[
                'eligible_for_training'
            ]
        );
    }

    public function test_it_creates_submission(): void
    {
        $submission =
            $this->service()->create([
                'source' =>
                    'nouveau mot',

                'target_fr' =>
                    'nouvelle traduction',

                'source_origin' =>
                    'Collecte humaine',

                'reference_origin' =>
                    'Validation humaine',

                'status' =>
                    'pending',
            ]);

        $this->assertInstanceOf(
            CorpusSubmission::class,
            $submission
        );

        $this->assertDatabaseHas(
            'corpus_submissions',
            [
                'source_normalized' =>
                    'nouveau mot',

                'status' =>
                    'pending',
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Validation scientifique
    |--------------------------------------------------------------------------
    */

    public function test_authenticated_user_can_validate_clean_submission(): void
    {
        $user =
            $this->createUser();

        $submission =
            $this->createSubmission([
                'source' =>
                    'validation propre',

                'target_fr' =>
                    'validation correcte',
            ]);

        $response =
            $this
                ->actingAs($user)
                ->post(
                    route(
                        'corpus-submissions.validate',
                        $submission
                    )
                );

        $response->assertRedirect(
            route(
                'corpus-submissions.show',
                $submission
            )
        );

        $response->assertSessionHas(
            'success'
        );

        $submission->refresh();

        $this->assertSame(
            'validated',
            $submission->status
        );

        $this->assertSame(
            $user->id,
            $submission->validated_by
        );

        $this->assertNotNull(
            $submission->validated_at
        );

        $this->assertNull(
            $submission->rejection_reason
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Protection doublon exact
    |--------------------------------------------------------------------------
    */

    public function test_exact_duplicate_cannot_be_validated(): void
    {
        $user =
            $this->createUser();

        $submission =
            $this->createSubmission([
                'source' =>
                    'doublon test',

                'target_fr' =>
                    'doublon français',
            ]);

        DB::table('corpus_submissions')
            ->where(
                'id',
                $submission->id
            )
            ->update([
                'duplicate_exact' =>
                    true,
            ]);

        $submission->refresh();

        $response =
            $this
                ->actingAs($user)
                ->post(
                    route(
                        'corpus-submissions.validate',
                        $submission
                    )
                );

        $response->assertRedirect(
            route(
                'corpus-submissions.show',
                $submission
            )
        );

        $response->assertSessionHas(
            'warning'
        );

        $submission->refresh();

        $this->assertSame(
            'pending',
            $submission->status
        );

        $this->assertNull(
            $submission->validated_at
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Protection conflit de traduction
    |--------------------------------------------------------------------------
    */

    public function test_translation_conflict_cannot_be_validated(): void
    {
        $user =
            $this->createUser();

        $submission =
            $this->createSubmission([
                'source' =>
                    'source conflictuelle',

                'target_fr' =>
                    'traduction proposée',
            ]);

        DB::table('corpus_submissions')
            ->where(
                'id',
                $submission->id
            )
            ->update([
                'source_conflict' =>
                    true,
            ]);

        $submission->refresh();

        $response =
            $this
                ->actingAs($user)
                ->post(
                    route(
                        'corpus-submissions.validate',
                        $submission
                    )
                );

        $response->assertRedirect(
            route(
                'corpus-submissions.show',
                $submission
            )
        );

        $response->assertSessionHas(
            'warning'
        );

        $submission->refresh();

        $this->assertSame(
            'pending',
            $submission->status
        );

        $this->assertNull(
            $submission->validated_at
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Rejet scientifique
    |--------------------------------------------------------------------------
    */

    public function test_authenticated_user_can_reject_submission_with_reason(): void
    {
        $user =
            $this->createUser();

        $submission =
            $this->createSubmission([
                'source' =>
                    'source rejetée',

                'target_fr' =>
                    'traduction rejetée',
            ]);

        $response =
            $this
                ->actingAs($user)
                ->post(
                    route(
                        'corpus-submissions.reject',
                        $submission
                    ),
                    [
                        'rejection_reason' =>
                            'La traduction française est linguistiquement incorrecte.',
                    ]
                );

        $response->assertRedirect(
            route(
                'corpus-submissions.show',
                $submission
            )
        );

        $response->assertSessionHas(
            'success'
        );

        $submission->refresh();

        $this->assertSame(
            'rejected',
            $submission->status
        );

        $this->assertSame(
            $user->id,
            $submission->validated_by
        );

        $this->assertNotNull(
            $submission->validated_at
        );

        $this->assertSame(
            'La traduction française est linguistiquement incorrecte.',
            $submission->rejection_reason
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Motif obligatoire
    |--------------------------------------------------------------------------
    */

    public function test_submission_cannot_be_rejected_without_reason(): void
    {
        $user =
            $this->createUser();

        $submission =
            $this->createSubmission([
                'source' =>
                    'source sans motif',

                'target_fr' =>
                    'traduction sans motif',
            ]);

        $response =
            $this
                ->actingAs($user)
                ->post(
                    route(
                        'corpus-submissions.reject',
                        $submission
                    ),
                    [
                        'rejection_reason' =>
                            '',
                    ]
                );

        $response->assertSessionHasErrors(
            'rejection_reason'
        );

        $submission->refresh();

        $this->assertSame(
            'pending',
            $submission->status
        );

        $this->assertNull(
            $submission->rejection_reason
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Remise en attente après validation
    |--------------------------------------------------------------------------
    */

    public function test_validated_submission_can_be_returned_to_pending(): void
    {
        $user =
            $this->createUser();

        $submission =
            $this->createSubmission([
                'source' =>
                    'retour attente',

                'target_fr' =>
                    'retour en attente',
            ]);

        $this
            ->actingAs($user)
            ->post(
                route(
                    'corpus-submissions.validate',
                    $submission
                )
            )
            ->assertSessionHas(
                'success'
            );

        $submission->refresh();

        $this->assertSame(
            'validated',
            $submission->status
        );

        $response =
            $this
                ->actingAs($user)
                ->post(
                    route(
                        'corpus-submissions.pending',
                        $submission
                    )
                );

        $response->assertRedirect(
            route(
                'corpus-submissions.show',
                $submission
            )
        );

        $response->assertSessionHas(
            'success'
        );

        $submission->refresh();

        $this->assertSame(
            'pending',
            $submission->status
        );

        $this->assertNull(
            $submission->validated_by
        );

        $this->assertNull(
            $submission->validated_at
        );

        $this->assertNull(
            $submission->rejection_reason
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Remise en attente après rejet
    |--------------------------------------------------------------------------
    */

    public function test_rejected_submission_can_be_returned_to_pending(): void
    {
        $user =
            $this->createUser();

        $submission =
            $this->createSubmission([
                'source' =>
                    'rejet puis attente',

                'target_fr' =>
                    'rejet puis réexamen',
            ]);

        $this
            ->actingAs($user)
            ->post(
                route(
                    'corpus-submissions.reject',
                    $submission
                ),
                [
                    'rejection_reason' =>
                        'Référence à vérifier.',
                ]
            )
            ->assertSessionHas(
                'success'
            );

        $submission->refresh();

        $this->assertSame(
            'rejected',
            $submission->status
        );

        $response =
            $this
                ->actingAs($user)
                ->post(
                    route(
                        'corpus-submissions.pending',
                        $submission
                    )
                );

        $response->assertSessionHas(
            'success'
        );

        $submission->refresh();

        $this->assertSame(
            'pending',
            $submission->status
        );

        $this->assertNull(
            $submission->validated_by
        );

        $this->assertNull(
            $submission->validated_at
        );

        $this->assertNull(
            $submission->rejection_reason
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Protection d'une donnée déjà importée
    |--------------------------------------------------------------------------
    */

    public function test_imported_submission_cannot_be_validated_again(): void
    {
        $user =
            $this->createUser();

        $submission =
            $this->createSubmission([
                'source' =>
                    'déjà importée validation',

                'target_fr' =>
                    'déjà dans le corpus',
            ]);

        DB::table('corpus_submissions')
            ->where(
                'id',
                $submission->id
            )
            ->update([
                'status' =>
                    'imported',
            ]);

        $submission->refresh();

        $response =
            $this
                ->actingAs($user)
                ->post(
                    route(
                        'corpus-submissions.validate',
                        $submission
                    )
                );

        $response->assertSessionHas(
            'warning'
        );

        $submission->refresh();

        $this->assertSame(
            'imported',
            $submission->status
        );
    }

    public function test_imported_submission_cannot_be_rejected(): void
    {
        $user =
            $this->createUser();

        $submission =
            $this->createSubmission([
                'source' =>
                    'déjà importée rejet',

                'target_fr' =>
                    'déjà intégrée',
            ]);

        DB::table('corpus_submissions')
            ->where(
                'id',
                $submission->id
            )
            ->update([
                'status' =>
                    'imported',
            ]);

        $submission->refresh();

        $response =
            $this
                ->actingAs($user)
                ->post(
                    route(
                        'corpus-submissions.reject',
                        $submission
                    ),
                    [
                        'rejection_reason' =>
                            'Tentative de rejet après import.',
                    ]
                );

        $response->assertSessionHas(
            'warning'
        );

        $submission->refresh();

        $this->assertSame(
            'imported',
            $submission->status
        );
    }

    public function test_imported_submission_cannot_be_returned_to_pending(): void
    {
        $user =
            $this->createUser();

        $submission =
            $this->createSubmission([
                'source' =>
                    'déjà importée attente',

                'target_fr' =>
                    'entrée officielle',
            ]);

        DB::table('corpus_submissions')
            ->where(
                'id',
                $submission->id
            )
            ->update([
                'status' =>
                    'imported',
            ]);

        $submission->refresh();

        $response =
            $this
                ->actingAs($user)
                ->post(
                    route(
                        'corpus-submissions.pending',
                        $submission
                    )
                );

        $response->assertSessionHas(
            'warning'
        );

        $submission->refresh();

        $this->assertSame(
            'imported',
            $submission->status
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Protection authentification
    |--------------------------------------------------------------------------
    */

    public function test_guest_cannot_validate_submission(): void
    {
        $submission =
            $this->createSubmission([
                'source' =>
                    'validation visiteur',

                'target_fr' =>
                    'validation interdite',
            ]);

        $response =
            $this->post(
                route(
                    'corpus-submissions.validate',
                    $submission
                )
            );

        $response->assertRedirect(
            route('login')
        );

        $submission->refresh();

        $this->assertSame(
            'pending',
            $submission->status
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Résolution scientifique des conflits linguistiques
    |--------------------------------------------------------------------------
    */

    public function test_conflict_is_initialized_as_unresolved_when_detected(): void
    {
        $this->createSubmission([
            'source' => 'mot ambigu',
            'target_fr' => 'première traduction',
        ]);

        $submission = $this->createSubmission([
            'source' => 'mot ambigu',
            'target_fr' => 'deuxième traduction',
        ]);

        $this->assertTrue($submission->source_conflict);
        $this->assertSame(
            CorpusSubmission::CONFLICT_UNRESOLVED,
            $submission->conflict_resolution
        );
        $this->assertNull($submission->conflict_resolution_reason);
        $this->assertNull($submission->conflict_resolved_at);
        $this->assertNull($submission->conflict_resolved_by);
    }

    public function test_conflict_can_be_accepted_as_legitimate_variant_with_traceability(): void
    {
        $user = $this->createUser();

        $this->createSubmission([
            'source' => 'kalima mushtaraka',
            'target_fr' => 'premier sens',
        ]);

        $submission = $this->createSubmission([
            'source' => 'kalima mushtaraka',
            'target_fr' => 'deuxième sens',
        ]);

        $resolved = $this->service()->acceptConflictAsVariant(
            $submission,
            $user->id,
            'Le même terme possède plusieurs sens selon le contexte.'
        );

        $this->assertTrue($resolved->source_conflict);
        $this->assertSame(
            CorpusSubmission::CONFLICT_ACCEPTED_VARIANT,
            $resolved->conflict_resolution
        );
        $this->assertSame(
            'Le même terme possède plusieurs sens selon le contexte.',
            $resolved->conflict_resolution_reason
        );
        $this->assertSame($user->id, $resolved->conflict_resolved_by);
        $this->assertNotNull($resolved->conflict_resolved_at);
        $this->assertSame(CorpusSubmission::STATUS_PENDING, $resolved->status);
        $this->assertTrue($resolved->hasAcceptedVariant());
        $this->assertTrue($resolved->hasCompleteConflictResolutionTrace());
    }

    public function test_conflict_variant_cannot_be_accepted_without_reason(): void
    {
        $user = $this->createUser();

        $this->createSubmission([
            'source' => 'source raison obligatoire',
            'target_fr' => 'premier sens',
        ]);

        $submission = $this->createSubmission([
            'source' => 'source raison obligatoire',
            'target_fr' => 'second sens',
        ]);

        try {
            $this->service()->acceptConflictAsVariant(
                $submission,
                $user->id,
                '   '
            );
            $this->fail('Une DomainException était attendue.');
        } catch (DomainException) {
            // Comportement attendu.
        }

        $submission->refresh();

        $this->assertSame(
            CorpusSubmission::CONFLICT_UNRESOLVED,
            $submission->conflict_resolution
        );
        $this->assertNull($submission->conflict_resolved_at);
        $this->assertNull($submission->conflict_resolved_by);
    }

    public function test_conflict_can_be_rejected_with_scientific_traceability(): void
    {
        $user = $this->createUser();

        $this->createSubmission([
            'source' => 'conflit rejet scientifique',
            'target_fr' => 'traduction correcte',
        ]);

        $submission = $this->createSubmission([
            'source' => 'conflit rejet scientifique',
            'target_fr' => 'traduction incorrecte',
        ]);

        $resolved = $this->service()->rejectConflict(
            $submission,
            $user->id,
            'La seconde traduction ne correspond pas au sens attesté.'
        );

        $this->assertTrue($resolved->source_conflict);
        $this->assertSame(
            CorpusSubmission::CONFLICT_REJECTED,
            $resolved->conflict_resolution
        );
        $this->assertSame(CorpusSubmission::STATUS_REJECTED, $resolved->status);
        $this->assertSame(
            'La seconde traduction ne correspond pas au sens attesté.',
            $resolved->conflict_resolution_reason
        );
        $this->assertSame(
            'La seconde traduction ne correspond pas au sens attesté.',
            $resolved->rejection_reason
        );
        $this->assertSame($user->id, $resolved->conflict_resolved_by);
        $this->assertNotNull($resolved->conflict_resolved_at);
        $this->assertTrue($resolved->hasRejectedConflict());
    }

    public function test_conflict_resolution_can_be_reset_before_import(): void
    {
        $user = $this->createUser();

        $this->createSubmission([
            'source' => 'conflit a reexaminer',
            'target_fr' => 'première interprétation',
        ]);

        $submission = $this->createSubmission([
            'source' => 'conflit a reexaminer',
            'target_fr' => 'seconde interprétation',
        ]);

        $submission = $this->service()->acceptConflictAsVariant(
            $submission,
            $user->id,
            'Variante provisoirement acceptée.'
        );

        $reset = $this->service()->resetConflictResolution($submission);

        $this->assertTrue($reset->source_conflict);
        $this->assertSame(
            CorpusSubmission::CONFLICT_UNRESOLVED,
            $reset->conflict_resolution
        );
        $this->assertSame(CorpusSubmission::STATUS_PENDING, $reset->status);
        $this->assertNull($reset->conflict_resolution_reason);
        $this->assertNull($reset->conflict_resolved_at);
        $this->assertNull($reset->conflict_resolved_by);
        $this->assertNull($reset->rejection_reason);
    }

    public function test_exact_duplicate_cannot_be_accepted_as_variant(): void
    {
        $user = $this->createUser();

        $submission = $this->createSubmission([
            'source' => 'doublon variante interdit',
            'target_fr' => 'même traduction',
        ]);

        DB::table('corpus_submissions')
            ->where('id', $submission->id)
            ->update([
                'source_conflict' => true,
                'duplicate_exact' => true,
            ]);

        $submission->refresh();

        $this->expectException(DomainException::class);

        $this->service()->acceptConflictAsVariant(
            $submission,
            $user->id,
            'Tentative invalide.'
        );
    }

    public function test_independent_evaluation_conflict_cannot_be_accepted_as_training_variant(): void
    {
        $user = $this->createUser();

        $submission = $this->createSubmission([
            'source' => 'evaluation variante protegee',
            'target_fr' => 'traduction de référence',
            'is_independent_evaluation' => true,
            'eligible_for_training' => true,
        ]);

        DB::table('corpus_submissions')
            ->where('id', $submission->id)
            ->update(['source_conflict' => true]);

        $submission->refresh();

        $this->assertTrue($submission->is_independent_evaluation);
        $this->assertFalse($submission->eligible_for_training);

        $this->expectException(DomainException::class);

        $this->service()->acceptConflictAsVariant(
            $submission,
            $user->id,
            'Cette donnée doit rester réservée au benchmark indépendant.'
        );
    }

    public function test_imported_submission_conflict_resolution_cannot_be_modified(): void
    {
        $user = $this->createUser();

        $submission = $this->createSubmission([
            'source' => 'conflit deja importe',
            'target_fr' => 'traduction historique',
        ]);

        DB::table('corpus_submissions')
            ->where('id', $submission->id)
            ->update([
                'source_conflict' => true,
                'status' => CorpusSubmission::STATUS_IMPORTED,
                'imported_at' => now(),
            ]);

        $submission->refresh();

        $this->expectException(DomainException::class);

        $this->service()->resetConflictResolution($submission);
    }

    public function test_new_submission_cannot_self_declare_as_accepted_variant(): void
    {
        $user = $this->createUser();

        $submission = $this->service()->create([
            'source' => 'tentative auto acceptation',
            'target_fr' => 'traduction proposée',
            'status' => CorpusSubmission::STATUS_PENDING,
            'eligible_for_training' => true,
            'is_independent_evaluation' => false,
            'created_by' => $user->id,
            'conflict_resolution' => CorpusSubmission::CONFLICT_ACCEPTED_VARIANT,
            'conflict_resolution_reason' => 'Valeur injectée depuis le formulaire.',
            'conflict_resolved_at' => now(),
            'conflict_resolved_by' => $user->id,
        ]);

        $this->assertSame(
            CorpusSubmission::CONFLICT_UNRESOLVED,
            $submission->conflict_resolution
        );
        $this->assertNull($submission->conflict_resolution_reason);
        $this->assertNull($submission->conflict_resolved_at);
        $this->assertNull($submission->conflict_resolved_by);
    }

}
