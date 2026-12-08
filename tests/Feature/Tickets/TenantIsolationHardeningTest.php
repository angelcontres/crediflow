<?php

namespace Tests\Feature\Tickets;

use App\Enums\LoanStatus;
use App\Models\LoanApplication;
use App\Models\Tenant;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_inactive_tenant_returns_404_on_api_and_web(): void
    {
        Tenant::create([
            'name' => 'Tenant Inactivo',
            'slug' => 'tenant-inactivo',
            'primary_color' => '#333333',
            'is_active' => false,
            'settings' => [],
        ]);

        $this->withHeaders(['X-Tenant' => 'tenant-inactivo'])
            ->getJson('/api/v1/applications')
            ->assertNotFound();

        $this->get('/t/tenant-inactivo')
            ->assertNotFound();
    }

    public function test_cross_tenant_mutations_are_rejected_with_404(): void
    {
        $rayo = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $rayoApp = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $rayo->id)
            ->firstOrFail();

        $this->withHeaders(['X-Tenant' => 'cooperativa-andes'])
            ->postJson("/api/v1/applications/{$rayoApp->id}/transition", [
                'to_status' => LoanStatus::CANCELLED->value,
            ])
            ->assertNotFound();

        $this->withHeaders(['X-Tenant' => 'cooperativa-andes'])
            ->postJson("/api/v1/applications/{$rayoApp->id}/evaluate")
            ->assertNotFound();

        $this->withHeaders(['X-Tenant' => 'cooperativa-andes'])
            ->postJson("/api/v1/applications/{$rayoApp->id}/disburse", [
                'channel' => 'ach',
                'destination_account' => '123456',
            ])
            ->assertNotFound();
    }

    public function test_tenant_context_is_cleared_after_request_and_does_not_leak_between_requests(): void
    {
        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->getJson('/api/v1/metrics')
            ->assertOk()
            ->assertJsonPath('tenant.slug', 'fintech-rayo');

        $this->assertNull(app(TenantContext::class)->get());

        $this->withHeaders(['X-Tenant' => 'cooperativa-andes'])
            ->getJson('/api/v1/metrics')
            ->assertOk()
            ->assertJsonPath('tenant.slug', 'cooperativa-andes');

        $this->assertNull(app(TenantContext::class)->get());
    }
}
