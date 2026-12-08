<?php

namespace Tests\Feature\Tickets;

use App\Enums\LoanStatus;
use App\Models\Applicant;
use App\Models\CreditProduct;
use App\Models\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoRoutingPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_tenant_setting_helper_returns_value_or_default(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $tenant->update(['settings' => ['min_credit_score' => 520, 'auto_approve_max_amount' => 600]]);

        $this->assertSame(520, $tenant->setting('min_credit_score', 550));
        $this->assertSame('fallback', $tenant->setting('non_existent_key', 'fallback'));
    }

    public function test_auto_routing_routes_to_rejected_pending_approval_and_under_review(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $tenant->update(['settings' => ['min_credit_score' => 520, 'auto_approve_max_amount' => 600]]);

        $product = CreditProduct::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('code', 'RAYO-EXP')
            ->firstOrFail();

        // 1. Low-score applicant (high DTI, short history, informal) -> rejected
        $lowApplicant = Applicant::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'document_number' => 'LOW-SCORE-01',
            'full_name' => 'Perfil Riesgo Alto',
            'email' => 'low@example.com',
            'monthly_income' => 300,
            'monthly_expenses' => 250,
            'employment_type' => 'informal',
            'credit_history_months' => 2,
        ]);

        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson('/api/v1/applications', [
                'applicant_id' => $lowApplicant->id,
                'credit_product_id' => $product->id,
                'requested_amount' => 400,
                'term_months' => 6,
                'purpose' => 'Prueba rechazo',
                'evaluate_sync' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', LoanStatus::REJECTED->value);

        // High-score applicant
        $highApplicant = Applicant::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'document_number' => 'HIGH-SCORE-01',
            'full_name' => 'Perfil Solvente',
            'email' => 'high@example.com',
            'monthly_income' => 3000,
            'monthly_expenses' => 400,
            'employment_type' => 'formal',
            'credit_history_months' => 48,
        ]);

        // 2. Score >= 520 and amount > 600 -> pending_approval
        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson('/api/v1/applications', [
                'applicant_id' => $highApplicant->id,
                'credit_product_id' => $product->id,
                'requested_amount' => 800,
                'term_months' => 6,
                'purpose' => 'Prueba comité',
                'evaluate_sync' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', LoanStatus::PENDING_APPROVAL->value);

        // 3. Score >= 520 and amount <= 600 -> under_review
        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson('/api/v1/applications', [
                'applicant_id' => $highApplicant->id,
                'credit_product_id' => $product->id,
                'requested_amount' => 500,
                'term_months' => 6,
                'purpose' => 'Prueba revisión estándar',
                'evaluate_sync' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', LoanStatus::UNDER_REVIEW->value);
    }
}
