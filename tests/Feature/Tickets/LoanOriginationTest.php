<?php

namespace Tests\Feature\Tickets;

use App\Enums\DocumentStatus;
use App\Jobs\EvaluateLoanRiskJob;
use App\Models\Applicant;
use App\Models\CreditProduct;
use App\Models\LoanApplication;
use App\Models\Tenant;
use App\Services\LoanCalculator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class LoanOriginationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_loan_calculator_computes_french_amortization_and_edge_cases(): void
    {
        $calculator = new LoanCalculator;

        // 1000 at 24% annual over 12 months => ~94.56
        $this->assertEqualsWithDelta(94.56, $calculator->calculateMonthlyPayment(1000, 24.0, 12), 0.01);
        // 0% annual rate
        $this->assertSame(100.0, $calculator->calculateMonthlyPayment(1200, 0.0, 12));
        // 0 term edge case
        $this->assertSame(500.0, $calculator->calculateMonthlyPayment(500, 24.0, 0));
    }

    public function test_origination_validates_product_ranges_and_cross_tenant_references(): void
    {
        $rayo = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $andes = Tenant::where('slug', 'cooperativa-andes')->firstOrFail();

        $rayoApplicant = Applicant::withoutGlobalScopes()->where('tenant_id', $rayo->id)->firstOrFail();
        $andesApplicant = Applicant::withoutGlobalScopes()->where('tenant_id', $andes->id)->firstOrFail();
        $product = CreditProduct::withoutGlobalScopes()
            ->where('tenant_id', $rayo->id)
            ->where('code', 'RAYO-EXP')
            ->firstOrFail();

        // Out-of-range amount
        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson('/api/v1/applications', [
                'applicant_id' => $rayoApplicant->id,
                'credit_product_id' => $product->id,
                'requested_amount' => $product->max_amount + 500,
                'term_months' => $product->min_term_months,
                'purpose' => 'Monto excedido',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['requested_amount']);

        // Out-of-range term
        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson('/api/v1/applications', [
                'applicant_id' => $rayoApplicant->id,
                'credit_product_id' => $product->id,
                'requested_amount' => $product->min_amount,
                'term_months' => $product->max_term_months + 12,
                'purpose' => 'Plazo excedido',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['term_months']);

        // Cross-tenant applicant_id
        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson('/api/v1/applications', [
                'applicant_id' => $andesApplicant->id,
                'credit_product_id' => $product->id,
                'requested_amount' => $product->min_amount,
                'term_months' => $product->min_term_months,
                'purpose' => 'Solicitante ajeno',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['applicant_id']);
    }

    public function test_evaluate_sync_does_not_dispatch_duplicate_queued_job(): void
    {
        Queue::fake();

        $rayo = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $applicant = Applicant::withoutGlobalScopes()
            ->where('tenant_id', $rayo->id)
            ->orderByDesc('monthly_income')
            ->firstOrFail();
        $product = CreditProduct::withoutGlobalScopes()
            ->where('tenant_id', $rayo->id)
            ->where('code', 'RAYO-EXP')
            ->firstOrFail();

        $response = $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson('/api/v1/applications', [
                'applicant_id' => $applicant->id,
                'credit_product_id' => $product->id,
                'requested_amount' => $product->min_amount,
                'term_months' => $product->min_term_months,
                'purpose' => 'Evaluación síncrona sin duplicado',
                'evaluate_sync' => true,
            ]);

        $response->assertCreated();
        Queue::assertPushed(EvaluateLoanRiskJob::class, 1);

        $app = LoanApplication::withoutGlobalScopes()->with('documents')->findOrFail($response->json('data.id'));
        $this->assertCount(3, $app->documents);
        $this->assertTrue($app->documents->every(fn ($doc) => $doc->status === DocumentStatus::PENDING));
    }
}
