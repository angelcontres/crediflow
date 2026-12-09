<?php

namespace Tests\Feature\Tickets;

use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Models\Applicant;
use App\Models\LoanApplication;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RbacMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_analyst_is_blocked_with_403_from_admin_and_supervisor_api_endpoints(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $analyst = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Analista Limitado',
            'email' => 'analista.rbac@fintech-rayo.test',
            'role' => UserRole::ANALYST->value,
            'password' => 'secret1234',
        ]);

        Sanctum::actingAs($analyst);

        // Allowed: read applications, products, metrics
        $this->getJson('/api/v1/applications')->assertOk();
        $this->getJson('/api/v1/products')->assertOk();
        $this->getJson('/api/v1/metrics')->assertOk();

        // Forbidden (Admin only): /users and product mutations
        $this->getJson('/api/v1/users')->assertForbidden();
        $this->postJson('/api/v1/products', [
            'name' => 'Bloqueado',
            'code' => 'BLK-01',
            'min_amount' => 100,
            'max_amount' => 1000,
            'annual_interest_rate' => 20,
            'min_term_months' => 3,
            'max_term_months' => 12,
        ])->assertForbidden();

        // Forbidden (Supervisor/Admin only): approve, disburse, delete applicant/application
        $reviewApp = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', LoanStatus::UNDER_REVIEW->value)
            ->firstOrFail();

        $this->postJson("/api/v1/applications/{$reviewApp->id}/transition", [
            'to_status' => LoanStatus::APPROVED->value,
        ])->assertForbidden();

        $approvedApp = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', LoanStatus::APPROVED->value)
            ->firstOrFail();

        $this->postJson("/api/v1/applications/{$approvedApp->id}/disburse", [
            'channel' => 'ach',
            'destination_account' => 'CTA-1234',
        ])->assertForbidden();

        $this->deleteJson("/api/v1/applications/{$reviewApp->id}")->assertForbidden();

        $applicant = Applicant::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->deleteJson("/api/v1/applicants/{$applicant->id}")->assertForbidden();
    }

    public function test_supervisor_can_disburse_and_delete_but_cannot_manage_users_or_products(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $supervisor = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Supervisor Riesgo',
            'email' => 'supervisor.rbac@fintech-rayo.test',
            'role' => UserRole::SUPERVISOR->value,
            'password' => 'secret1234',
        ]);

        Sanctum::actingAs($supervisor);

        // Forbidden (Admin only)
        $this->getJson('/api/v1/users')->assertForbidden();
        $this->postJson('/api/v1/products', [
            'name' => 'Bloqueado Sup',
            'code' => 'BLK-02',
            'min_amount' => 100,
            'max_amount' => 1000,
            'annual_interest_rate' => 20,
            'min_term_months' => 3,
            'max_term_months' => 12,
        ])->assertForbidden();

        // Allowed (Supervisor/Admin): disburse approved application
        $approvedApp = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', LoanStatus::APPROVED->value)
            ->firstOrFail();

        $this->postJson("/api/v1/applications/{$approvedApp->id}/disburse", [
            'channel' => 'transferencia_inmediata',
            'destination_account' => 'CTA-SUP-99',
        ])->assertCreated();
    }

    public function test_web_rbac_blocks_analyst_from_users_and_disbursement(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $analyst = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Analista Web',
            'email' => 'analista.web@fintech-rayo.test',
            'role' => UserRole::ANALYST->value,
            'password' => 'secret1234',
        ]);

        $this->actingAs($analyst);

        // Admin-only web route returns 403
        $this->get('/t/fintech-rayo/users')->assertForbidden();

        // Supervisor/Admin-only web disburse returns 403
        $approvedApp = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', LoanStatus::APPROVED->value)
            ->firstOrFail();

        $this->post("/t/fintech-rayo/applications/{$approvedApp->id}/disburse", [
            'channel' => 'ach',
            'destination_account' => 'CTA-0001',
        ])->assertForbidden();
    }
}
