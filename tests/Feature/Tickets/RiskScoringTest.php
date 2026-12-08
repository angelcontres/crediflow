<?php

namespace Tests\Feature\Tickets;

use App\Enums\LoanStatus;
use App\Enums\RiskTier;
use App\Jobs\EvaluateLoanRiskJob;
use App\Models\Applicant;
use App\Models\CreditProduct;
use App\Models\LoanApplication;
use App\Models\Tenant;
use App\Services\LoanCalculator;
use App\Services\LoanWorkflowService;
use App\Support\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RiskScoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_dti_ratio_calculation_handles_normal_and_zero_income(): void
    {
        $calculator = new LoanCalculator;

        $this->assertSame(0.5, $calculator->calculateDtiRatio(400, 100, 1000));
        $this->assertSame(1.0, $calculator->calculateDtiRatio(400, 100, 0));
    }

    public function test_evaluate_loan_risk_job_persists_score_tier_breakdown_and_clears_context(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $applicant = Applicant::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('monthly_income')
            ->firstOrFail();
        $product = CreditProduct::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('code', 'RAYO-EXP')
            ->firstOrFail();

        Queue::fake();

        $workflow = app(LoanWorkflowService::class);
        $application = $workflow->createApplication($tenant, [
            'applicant_id' => $applicant->id,
            'credit_product_id' => $product->id,
            'requested_amount' => 300,
            'term_months' => 6,
            'purpose' => 'Scoring test',
        ]);

        (new EvaluateLoanRiskJob($application->id, $tenant->id))->handle(
            app(TenantContext::class),
            $workflow,
            new LoanCalculator,
        );

        $this->assertNull(app(TenantContext::class)->get());

        $evaluated = LoanApplication::withoutGlobalScopes()->findOrFail($application->id);
        $this->assertGreaterThanOrEqual(0, $evaluated->risk_score);
        $this->assertLessThanOrEqual(1000, $evaluated->risk_score);
        $this->assertInstanceOf(RiskTier::class, $evaluated->risk_tier);
        $this->assertArrayHasKey('dti_ratio', $evaluated->scoring_breakdown);
        $this->assertArrayHasKey('final_score', $evaluated->scoring_breakdown);
        $this->assertNotSame(LoanStatus::SUBMITTED, $evaluated->status);
    }

    public function test_api_and_web_evaluate_endpoints_are_idempotent_for_non_submitted_applications(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $applicant = Applicant::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('monthly_income')
            ->firstOrFail();
        $product = CreditProduct::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('code', 'RAYO-EXP')
            ->firstOrFail();

        Queue::fake();

        $app = app(LoanWorkflowService::class)->createApplication($tenant, [
            'applicant_id' => $applicant->id,
            'credit_product_id' => $product->id,
            'requested_amount' => 300,
            'term_months' => 6,
            'purpose' => 'Idempotency test',
        ]);

        $first = $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson("/api/v1/applications/{$app->id}/evaluate")
            ->assertOk();

        $score = $first->json('data.risk_score');

        // Calling web evaluate on already-evaluated application should not error or change score
        $this->post("/t/fintech-rayo/applications/{$app->id}/evaluate")
            ->assertRedirect("/t/fintech-rayo/applications/{$app->id}");

        $this->assertSame($score, LoanApplication::withoutGlobalScopes()->findOrFail($app->id)->risk_score);
    }
}
