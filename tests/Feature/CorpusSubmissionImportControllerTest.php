<?php

namespace Tests\Feature;

use App\Models\CorpusSubmission;
use App\Models\User;
use App\Services\CorpusSubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorpusSubmissionImportControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée une proposition propre et validée,
     * utilisable pour les tests d'import HTTP.
     */
    private function createValidatedSubmission(
        User $user,
        array $overrides = []
    ): CorpusSubmission {
        /** @var CorpusSubmissionService $service */
        $service = app(CorpusSubmissionService::class);

        $submission = $service->create(array_merge([
            'source' => 'ana machi al soug',
            'target_fr' => 'je vais au marché',
            'entry_type' => 'auto',

            'domain' => 'general',
            'register' => 'general',

            'source_origin' => 'Test automatisé',
            'reference_origin' => 'CorpusSubmissionImportControllerTest',
            'collector' => 'PHPUnit',

            'notes' => 'Donnée créée uniquement pour le test HTTP.',

            'status' => 'pending',

            'eligible_for_training' => true,
            'is_independent_evaluation' => false,

            'created_by' => $user->id,
        ], $overrides));

        $submission->update([
            'status' => 'validated',
            'validated_by' => $user->id,
            'validated_at' => now(),
        ]);

        return $submission->fresh();
    }

    /**
     * Un utilisateur authentifié et vérifié peut importer
     * une proposition propre, validée et éligible.
     */
    public function test_authenticated_user_can_import_validated_submission(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $submission = $this->createValidatedSubmission($user);

        $response = $this
            ->actingAs($user)
            ->post(
                route(
                    'corpus-submissions.import',
                    $submission
                )
            );

        $response->assertRedirect(
            route(
                'corpus-submissions.show',
                $submission
            )
        );

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('corpus_submissions', [
            'id' => $submission->id,
            'status' => 'imported',
        ]);

        $this->assertDatabaseHas('corpus_entries', [
            'ar_td_latin' => 'ana machi al soug',
            'fr' => 'je vais au marché',
            'status' => 'validated',
            'source_type' => 'corpus_submission',
        ]);
    }

    /**
     * Un visiteur non authentifié ne doit jamais pouvoir
     * importer une proposition.
     */
    public function test_guest_cannot_import_submission(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $submission = $this->createValidatedSubmission(
            $user,
            [
                'source' => 'houwa ja',
                'target_fr' => 'il est venu',
            ]
        );

        $response = $this->post(
            route(
                'corpus-submissions.import',
                $submission
            )
        );

        $response->assertRedirect(route('login'));

        $this->assertDatabaseHas('corpus_submissions', [
            'id' => $submission->id,
            'status' => 'validated',
        ]);

        $this->assertDatabaseMissing('corpus_entries', [
            'ar_td_latin' => 'houwa ja',
            'fr' => 'il est venu',
        ]);
    }

    /**
     * Une donnée réservée à une évaluation indépendante
     * ne doit pas entrer dans le corpus d'entraînement.
     */
    public function test_independent_evaluation_submission_cannot_be_imported(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $submission = $this->createValidatedSubmission(
            $user,
            [
                'source' => 'kalima ikhtibar',
                'target_fr' => 'mot de test',
                'is_independent_evaluation' => true,
                'eligible_for_training' => true,
                'campaign_code' => 'TEST-INDEPENDENT-01',
            ]
        );

        $response = $this
            ->actingAs($user)
            ->post(
                route(
                    'corpus-submissions.import',
                    $submission
                )
            );

        $response->assertRedirect(
            route(
                'corpus-submissions.show',
                $submission
            )
        );

        $response->assertSessionHas('warning');

        $this->assertDatabaseHas('corpus_submissions', [
            'id' => $submission->id,
            'status' => 'validated',
        ]);

        $this->assertDatabaseMissing('corpus_entries', [
            'ar_td_latin' => 'kalima ikhtibar',
            'fr' => 'mot de test',
        ]);
    }

    /**
     * Une proposition encore en attente ne peut pas contourner
     * l'étape de validation en appelant directement la route HTTP.
     */
    public function test_pending_submission_cannot_be_imported_through_http_route(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        /** @var CorpusSubmissionService $service */
        $service = app(CorpusSubmissionService::class);

        $submission = $service->create([
            'source' => 'ana gaid hina',
            'target_fr' => 'je suis assis ici',
            'entry_type' => 'auto',

            'domain' => 'general',
            'register' => 'general',

            'source_origin' => 'Test automatisé',
            'reference_origin' => 'CorpusSubmissionImportControllerTest',
            'collector' => 'PHPUnit',

            'status' => 'pending',

            'eligible_for_training' => true,
            'is_independent_evaluation' => false,

            'created_by' => $user->id,
        ]);

        $response = $this
            ->actingAs($user)
            ->post(
                route(
                    'corpus-submissions.import',
                    $submission
                )
            );

        $response->assertRedirect(
            route(
                'corpus-submissions.show',
                $submission
            )
        );

        $response->assertSessionHas('warning');

        $this->assertDatabaseHas('corpus_submissions', [
            'id' => $submission->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseMissing('corpus_entries', [
            'ar_td_latin' => 'ana gaid hina',
            'fr' => 'je suis assis ici',
        ]);
    }
}