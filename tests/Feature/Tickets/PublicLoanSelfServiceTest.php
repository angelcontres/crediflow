<?php

namespace Tests\Feature\Tickets;

use App\Models\CreditProduct;
use App\Models\LoanApplication;
use App\Models\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicLoanSelfServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_visitor_can_submit_microcredit_and_track_status(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $product = CreditProduct::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->firstOrFail();

        $this->get('/solicitar')
            ->assertOk()
            ->assertSee('Solicita tu Microcrédito en Línea');

        $response = $this->post('/solicitar', [
            'tenant_id' => $tenant->id,
            'credit_product_id' => $product->id,
            'full_name' => 'Sofía Andrade',
            'document_number' => '1755443322',
            'email' => 'sofia.andrade@example.com',
            'phone' => '0998877665',
            'monthly_income' => 1500,
            'monthly_expenses' => 450,
            'employment_type' => 'formal',
            'credit_history_months' => 36,
            'requested_amount' => 600,
            'term_months' => 6,
            'purpose' => 'Capital para inventario de tienda',
        ]);

        $application = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->latest('id')
            ->firstOrFail();

        $response->assertRedirect(route('public.track', [
            'code' => $application->reference_code,
            'document' => '1755443322',
        ]));

        $this->assertNotNull($application->risk_score);
        $this->assertCount(3, $application->documents()->withoutGlobalScopes()->get());

        // Tracking with matching code + document succeeds
        $this->get(route('public.track', [
            'code' => $application->reference_code,
            'document' => '1755443322',
        ]))
            ->assertOk()
            ->assertSee($application->reference_code)
            ->assertSee('Sofía Andrade');

        // Full history lookup by document + email shows profile, schedule, and audit trail
        $this->get(route('public.track', [
            'mode' => 'history',
            'document' => '1755443322',
            'email' => 'sofia.andrade@example.com',
        ]))
            ->assertOk()
            ->assertSee('Sofía Andrade')
            ->assertSee('PERFIL FINANCIERO')
            ->assertSee('Tabla de Amortización (6 cuotas)')
            ->assertSee('Historial Cronológico de Estados')
            ->assertSee($application->reference_code);

        // Tracking with wrong document does NOT leak application details
        $this->get(route('public.track', [
            'code' => $application->reference_code,
            'document' => '0000000000',
        ]))
            ->assertOk()
            ->assertDontSee('Sofía Andrade')
            ->assertSee('No encontramos una solicitud');
    }

    public function test_workspace_renders_modern_sidebar_layout(): void
    {
        $this->get('/t/fintech-rayo')
            ->assertOk()
            ->assertSee('workspace-sidebar')
            ->assertSee('Panel y Cartera')
            ->assertSee('Productos de Crédito');
    }
}
