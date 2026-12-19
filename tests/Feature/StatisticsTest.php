<?php
namespace Tests\Feature;
use App\Models\User;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

// Nouveau candidat, pas le test historique. SQLite memoire obligatoire.
class StatisticsTest extends TestCase
{
    protected function beforeRefreshingDatabase(): void
    {
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Tests autorises uniquement sur SQLite en memoire.');
        }
    }
    use RefreshDatabase;
    public function test_guest_redirect(): void
    {
        $this->get(route('statistics.index'))->assertRedirect(route('login'));
    }
    public function test_statistics_view(): void
    {
        $this->actingAs(User::factory()->create())->get(route('statistics.index'))
            ->assertOk()->assertViewIs('statistics.index')
            ->assertViewHasAll(['general','lengths','dataHealth','scientificSettings','ml','byDomain']);
    }
}
