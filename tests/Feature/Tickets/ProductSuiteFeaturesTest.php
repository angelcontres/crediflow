<?php

namespace Tests\Feature\Tickets;

use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Models\AppNotification;
use App\Models\LoanApplication;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSuiteFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_client_can_pay_installment_receive_notification_and_view_printable_receipt(): void
    {
        $client = User::withoutGlobalScopes()->where('email', 'cliente@crediflow.test')->firstOrFail();
        $this->actingAs($client);

        $disbursed = LoanApplication::withoutGlobalScopes()
            ->where('status', LoanStatus::DISBURSED->value)
            ->whereHas('applicant', fn ($q) => $q->withoutGlobalScopes()->where('document_number', '17234011201'))
            ->firstOrFail();

        $this->post("/mi-cuenta/creditos/{$disbursed->reference_code}/pagar", [
            'payment_method' => 'transferencia',
        ])->assertRedirect("/mi-cuenta?ref={$disbursed->reference_code}");

        $this->assertDatabaseHas('loan_payments', [
            'loan_application_id' => $disbursed->id,
            'installment_number' => 1,
            'payment_method' => 'transferencia',
        ]);

        // Notification generated & mark-all-read works
        $this->assertTrue(
            AppNotification::where('user_id', $client->id)->whereNull('read_at')->exists()
        );
        $this->post('/notificaciones/leer')->assertRedirect();
        $this->assertFalse(
            AppNotification::where('user_id', $client->id)->whereNull('read_at')->exists()
        );

        // Printable receipt renders cleanly
        $this->get("/comprobante/{$disbursed->reference_code}")
            ->assertOk()
            ->assertSee($disbursed->reference_code)
            ->assertSee('Estado de Cuenta y Comprobante');
    }

    public function test_api_payments_endpoints_record_and_list_installments(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $disbursed = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', LoanStatus::DISBURSED->value)
            ->firstOrFail();

        $this->actingAsTenant('fintech-rayo')
            ->postJson("/api/v1/applications/{$disbursed->id}/payments", [
                'payment_method' => 'tarjeta',
            ])
            ->assertCreated()
            ->assertJsonPath('data.installment_number', 1);

        $this->actingAsTenant('fintech-rayo')
            ->getJson("/api/v1/applications/{$disbursed->id}/payments")
            ->assertOk()
            ->assertJsonPath('paid_installments', 1);
    }

    public function test_white_label_tenant_settings_are_admin_only_and_persist(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $analyst = User::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('role', UserRole::ANALYST->value)
            ->firstOrFail();
        $admin = User::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('role', UserRole::ADMIN->value)
            ->firstOrFail();

        $this->actingAs($analyst)
            ->get('/t/fintech-rayo/settings')
            ->assertForbidden();

        $this->actingAs($admin)
            ->get('/t/fintech-rayo/settings')
            ->assertOk()
            ->assertSee('Ajustes de la Entidad');

        $this->actingAs($admin)
            ->put('/t/fintech-rayo/settings', [
                'name' => 'Fintech Rayo Pro',
                'primary_color' => '#8b5cf6',
                'min_credit_score' => 580,
                'auto_approve_max_amount' => 1200,
                'currency' => 'USD',
            ])
            ->assertRedirect('/t/fintech-rayo/settings');

        $fresh = $tenant->fresh();
        $this->assertSame('Fintech Rayo Pro', $fresh->name);
        $this->assertSame('#8b5cf6', $fresh->primary_color);
        $this->assertSame(580, $fresh->setting('min_credit_score'));
    }

    public function test_dashboard_charts_and_interactive_api_docs_render_successfully(): void
    {
        $this->get('/t/fintech-rayo')
            ->assertOk()
            ->assertSee('chart-funnel')
            ->assertSee('chart-risk')
            ->assertSee('chart-products');

        $this->get('/api/docs')
            ->assertOk()
            ->assertSee('CrediFlow API Playground');

        $this->getJson('/api/openapi.json')
            ->assertOk()
            ->assertJsonPath('openapi', '3.0.3')
            ->assertJsonPath('info.title', 'CrediFlow REST API v1');
    }
}
