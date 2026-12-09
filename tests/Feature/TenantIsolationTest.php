<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\Tenant;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_api_isolates_applications_by_x_tenant_header(): void
    {
        $rayo = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $andes = Tenant::where('slug', 'cooperativa-andes')->firstOrFail();

        $rayoApplication = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $rayo->id)
            ->firstOrFail();

        $responseRayo = $this->actingAsTenant('fintech-rayo')
            ->getJson('/api/v1/applications');

        $responseRayo->assertOk()
            ->assertHeader('X-Response-Time-Ms');

        foreach ($responseRayo->json('data') as $item) {
            $this->assertSame($rayo->id, $item['tenant_id']);
        }

        $responseAndes = $this->actingAsTenant('cooperativa-andes')
            ->getJson('/api/v1/applications');

        $responseAndes->assertOk();
        foreach ($responseAndes->json('data') as $item) {
            $this->assertSame($andes->id, $item['tenant_id']);
        }

        $this->actingAsTenant('cooperativa-andes')
            ->getJson("/api/v1/applications/{$rayoApplication->id}")
            ->assertNotFound();
    }

    public function test_eloquent_global_scope_prevents_cross_tenant_queries(): void
    {
        $rayo = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $andes = Tenant::where('slug', 'cooperativa-andes')->firstOrFail();

        $andesApp = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $andes->id)
            ->firstOrFail();

        $context = app(TenantContext::class);
        $context->set($rayo);

        try {
            $this->assertNull(LoanApplication::query()->find($andesApp->id));
            $this->assertTrue(
                LoanApplication::query()->get()->every(fn ($app) => $app->tenant_id === $rayo->id),
            );
        } finally {
            $context->clear();
        }
    }

    public function test_missing_or_invalid_tenant_returns_404_json(): void
    {
        // Unauthenticated requests are rejected at Layer 1 (401 Unauthorized)
        $this->getJson('/api/v1/applications')->assertUnauthorized();

        // Authenticated requests targeting a non-existent tenant return 404
        $this->actingAsTenant('fintech-rayo')
            ->withHeaders(['X-Tenant' => 'no-existe'])
            ->getJson('/api/v1/applications')
            ->assertNotFound();
    }
}
