<?php

namespace Tests\Feature\Tickets;

use App\Models\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_portal_renders_all_active_tenants_and_hides_inactive_ones(): void
    {
        Tenant::create([
            'name' => 'Entidad Inactiva',
            'slug' => 'entidad-inactiva',
            'primary_color' => '#111111',
            'is_active' => false,
            'settings' => [],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Fintech Rayo')
            ->assertSee('/t/fintech-rayo')
            ->assertSee('Cooperativa Andes')
            ->assertSee('/t/cooperativa-andes')
            ->assertSee('MicroFinanzas Sol')
            ->assertSee('/t/microfinanzas-sol')
            ->assertDontSee('Entidad Inactiva');
    }

    public function test_api_tenants_endpoint_returns_only_active_tenants_with_latency_header(): void
    {
        Tenant::create([
            'name' => 'Entidad Inactiva',
            'slug' => 'entidad-inactiva',
            'primary_color' => '#111111',
            'is_active' => false,
            'settings' => [],
        ]);

        $response = $this->getJson('/api/v1/tenants');

        $response->assertOk()
            ->assertHeader('X-Response-Time-Ms')
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'slug', 'primary_color', 'settings'],
                ],
            ]);

        $slugs = collect($response->json('data'))->pluck('slug')->all();
        $this->assertNotContains('entidad-inactiva', $slugs);
    }
}
