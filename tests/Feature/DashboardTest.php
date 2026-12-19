<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_access_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('dashboard'));

        $response->assertOk();

        $response->assertViewIs('dashboard');
    }

    public function test_dashboard_receives_scientific_statistics(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('dashboard'));

        $response->assertOk();

        $response->assertViewHasAll([
            'totalEntries',
            'validatedEntries',
            'pendingEntries',
            'rejectedEntries',
            'qualityAverage',
            'validatedPercentage',
            'pendingPercentage',
            'rejectedPercentage',
            'domains',
        ]);
    }

    public function test_dashboard_receives_model_and_dataset_data(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('dashboard'));

        $response->assertOk();

        $response->assertViewHasAll([
            'activeModel',
            'latestDataset',
            'datasetSettings',
            'tokenizerSettings',
            'trainingSettings',
            'inferenceSettings',
            'modelCount',
            'completedModels',
        ]);
    }

    public function test_dashboard_receives_recent_activities(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('dashboard'));

        $response->assertOk();

        $response->assertViewHasAll([
            'recentValidations',
            'recentImports',
            'recentCampaigns',
            'recentTranslations',
            'campaignCount',
            'translationCount',
        ]);
    }
}
