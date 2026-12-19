<?php

namespace Tests\Feature;

use App\Models\CorpusSubmission;
use App\Models\User;
use App\Services\CorpusSubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorpusSubmissionConflictControllerTest extends TestCase
{
    use RefreshDatabase;

    private function service(): CorpusSubmissionService
    {
        return app(CorpusSubmissionService::class);
    }

    private function createUser(): User
    {
        return User::factory()->create([
            'email_verified_at' => now(),
        ]);
    }

    private function createSubmission(array $overrides = []): CorpusSubmission
    {
        return $this->service()->create(array_merge([
            'source' => 'source conflit http',
            'target_fr' => 'traduction http',
            'source_origin' => 'Collecte humaine',
            'reference_origin' => 'Validation humaine',
            'status' => CorpusSubmission::STATUS_PENDING,
            'eligible_for_training' => true,
            'is_independent_evaluation' => false,
        ], $overrides));
    }

    private function createConflict(
        string $source,
        string $firstTarget,
        string $secondTarget
    ): CorpusSubmission {
        $this->createSubmission([
            'source' => $source,
            'target_fr' => $firstTarget,
        ]);

        return $this->createSubmission([
            'source' => $source,
            'target_fr' => $secondTarget,
        ]);
    }

    public function test_authenticated_user_can_accept_conflict_variant_through_http(): void
    {
        $user = $this->createUser();

        $submission = $this->createConflict(
            'http variante acceptee',
            'premier sens',
            'second sens'
        );

        $response = $this
            ->actingAs($user)
            ->post(
                route(
                    'corpus-submissions.conflict.accept-variant',
                    $submission
                ),
                [
                    'conflict_resolution_reason' =>
                        'Les deux traductions sont attestées selon le contexte.',
                ]
            );

        $response->assertRedirect(
            route('corpus-submissions.show', $submission)
        );
        $response->assertSessionHas('success');

        $submission->refresh();

        $this->assertTrue($submission->source_conflict);
        $this->assertSame(
            CorpusSubmission::CONFLICT_ACCEPTED_VARIANT,
            $submission->conflict_resolution
        );
        $this->assertSame(
            'Les deux traductions sont attestées selon le contexte.',
            $submission->conflict_resolution_reason
        );
        $this->assertSame(
            $user->id,
            $submission->conflict_resolved_by
        );
        $this->assertNotNull($submission->conflict_resolved_at);
        $this->assertSame(
            CorpusSubmission::STATUS_PENDING,
            $submission->status
        );
        $this->assertTrue(
            $submission->hasCompleteConflictResolutionTrace()
        );
    }

    public function test_http_conflict_acceptance_requires_reason(): void
    {
        $user = $this->createUser();

        $submission = $this->createConflict(
            'http motif obligatoire',
            'sens un',
            'sens deux'
        );

        $response = $this
            ->actingAs($user)
            ->post(
                route(
                    'corpus-submissions.conflict.accept-variant',
                    $submission
                ),
                [
                    'conflict_resolution_reason' => '',
                ]
            );

        $response->assertSessionHasErrors(
            'conflict_resolution_reason'
        );

        $submission->refresh();

        $this->assertSame(
            CorpusSubmission::CONFLICT_UNRESOLVED,
            $submission->conflict_resolution
        );
        $this->assertNull($submission->conflict_resolved_at);
        $this->assertNull($submission->conflict_resolved_by);
    }

    public function test_accepted_conflict_variant_can_then_be_validated_through_http(): void
    {
        $user = $this->createUser();

        $submission = $this->createConflict(
            'http validation variante',
            'première traduction',
            'seconde traduction'
        );

        $this
            ->actingAs($user)
            ->post(
                route(
                    'corpus-submissions.conflict.accept-variant',
                    $submission
                ),
                [
                    'conflict_resolution_reason' =>
                        'Variante légitime confirmée par expertise humaine.',
                ]
            )
            ->assertSessionHas('success');

        $submission->refresh();

        $response = $this
            ->actingAs($user)
            ->post(
                route(
                    'corpus-submissions.validate',
                    $submission
                )
            );

        $response->assertRedirect(
            route('corpus-submissions.show', $submission)
        );
        $response->assertSessionHas('success');

        $submission->refresh();

        $this->assertSame(
            CorpusSubmission::STATUS_VALIDATED,
            $submission->status
        );
        $this->assertSame(
            CorpusSubmission::CONFLICT_ACCEPTED_VARIANT,
            $submission->conflict_resolution
        );
        $this->assertSame(
            $user->id,
            $submission->validated_by
        );
        $this->assertNotNull($submission->validated_at);
    }

    public function test_authenticated_user_can_reject_conflict_through_http(): void
    {
        $user = $this->createUser();

        $submission = $this->createConflict(
            'http rejet conflit',
            'traduction attestée',
            'traduction non attestée'
        );

        $reason =
            'La seconde traduction ne correspond pas au sens vérifié.';

        $response = $this
            ->actingAs($user)
            ->post(
                route(
                    'corpus-submissions.conflict.reject',
                    $submission
                ),
                [
                    'conflict_resolution_reason' => $reason,
                ]
            );

        $response->assertRedirect(
            route('corpus-submissions.show', $submission)
        );
        $response->assertSessionHas('success');

        $submission->refresh();

        $this->assertSame(
            CorpusSubmission::CONFLICT_REJECTED,
            $submission->conflict_resolution
        );
        $this->assertSame(
            CorpusSubmission::STATUS_REJECTED,
            $submission->status
        );
        $this->assertSame(
            $reason,
            $submission->conflict_resolution_reason
        );
        $this->assertSame(
            $reason,
            $submission->rejection_reason
        );
        $this->assertSame(
            $user->id,
            $submission->conflict_resolved_by
        );
        $this->assertNotNull($submission->conflict_resolved_at);
    }

    public function test_authenticated_user_can_reset_conflict_resolution_through_http(): void
    {
        $user = $this->createUser();

        $submission = $this->createConflict(
            'http reset conflit',
            'sens initial',
            'sens alternatif'
        );

        $this
            ->actingAs($user)
            ->post(
                route(
                    'corpus-submissions.conflict.accept-variant',
                    $submission
                ),
                [
                    'conflict_resolution_reason' =>
                        'Acceptation provisoire avant réexamen.',
                ]
            )
            ->assertSessionHas('success');

        $submission->refresh();

        $response = $this
            ->actingAs($user)
            ->post(
                route(
                    'corpus-submissions.conflict.reset',
                    $submission
                )
            );

        $response->assertRedirect(
            route('corpus-submissions.show', $submission)
        );
        $response->assertSessionHas('success');

        $submission->refresh();

        $this->assertTrue($submission->source_conflict);
        $this->assertSame(
            CorpusSubmission::CONFLICT_UNRESOLVED,
            $submission->conflict_resolution
        );
        $this->assertSame(
            CorpusSubmission::STATUS_PENDING,
            $submission->status
        );
        $this->assertNull(
            $submission->conflict_resolution_reason
        );
        $this->assertNull(
            $submission->conflict_resolved_at
        );
        $this->assertNull(
            $submission->conflict_resolved_by
        );
        $this->assertNull($submission->rejection_reason);
    }

    public function test_guest_cannot_resolve_conflict_through_http(): void
    {
        $submission = $this->createConflict(
            'http conflit visiteur',
            'premier sens',
            'second sens'
        );

        $response = $this->post(
            route(
                'corpus-submissions.conflict.accept-variant',
                $submission
            ),
            [
                'conflict_resolution_reason' =>
                    'Tentative non authentifiée.',
            ]
        );

        $response->assertRedirect(route('login'));

        $submission->refresh();

        $this->assertSame(
            CorpusSubmission::CONFLICT_UNRESOLVED,
            $submission->conflict_resolution
        );
        $this->assertNull(
            $submission->conflict_resolved_by
        );
    }
}