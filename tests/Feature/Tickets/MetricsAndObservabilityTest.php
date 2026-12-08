<?php

namespace Tests\Feature\Tickets;

use App\Enums\LoanStatus;
use App\Models\Applicant;
use App\Models\CreditProduct;
use App\Models\LoanApplication;
use App\Models\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetricsAndObservabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_metrics_endpoint_returns_kpis_and_invalidates_cache_on_new_application(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();

        $initial = $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->getJson('/api/v1/metrics')
            ->assertOk()
            ->assertHeader('X-Response-Time-Ms')
            ->assertJsonStructure([
                'tenant' => ['id', 'name', 'slug'],
                'data' => ['total', 'by_status', 'total_disbursed_amount', 'avg_risk_score', 'pending_jobs'],
            ]);

        $initialTotal = $initial->json('data.total');

        $applicant = Applicant::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();
        $product = CreditProduct::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('code', 'RAYO-EXP')->firstOrFail();

        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson('/api/v1/applications', [
                'applicant_id' => $applicant->id,
                'credit_product_id' => $product->id,
                'requested_amount' => $product->min_amount,
                'term_months' => $product->min_term_months,
                'purpose' => 'Cache invalidation test',
            ])
            ->assertCreated();

        $updated = $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->getJson('/api/v1/metrics')
            ->assertOk();

        $this->assertSame($initialTotal + 1, $updated->json('data.total'));
    }

    public function test_dashboard_filters_by_status_and_health_reports_db_latency(): void
    {
        $this->get('/t/fintech-rayo?status='.LoanStatus::UNDER_REVIEW->value)
            ->assertOk()
            ->assertHeader('X-Response-Time-Ms');

        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertHeader('X-Response-Time-Ms')
            ->assertJsonPath('status', 'healthy')
            ->assertJsonPath('database.status', 'ok')
            ->assertJsonStructure(['database' => ['connection', 'status', 'latency_ms'], 'timestamp']);

        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $app = LoanApplication::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();

        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->getJson("/api/v1/applications/{$app->id}")
            ->assertOk()
            ->assertJsonStructure(['data' => ['workflow_logs']]);

        $this->get('/t/fintech-rayo?q='.urlencode($app->reference_code))
            ->assertOk()
            ->assertSee($app->reference_code);

        $this->get('/t/fintech-rayo?q=NO-EXISTE-99999')
            ->assertOk()
            ->assertSee('No hay solicitudes registradas para este filtro.');
    }
}
