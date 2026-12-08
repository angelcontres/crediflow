<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\LoanStatus;
use App\Jobs\EvaluateLoanRiskJob;
use App\Models\Applicant;
use App\Models\CreditProduct;
use App\Models\LoanApplication;
use App\Models\Tenant;
use App\Services\LoanWorkflowService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LoanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_creating_application_generates_documents_logs_and_dispatches_scoring_job(): void
    {
        Queue::fake();

        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $applicant = Applicant::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();
        $product = CreditProduct::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('code', 'RAYO-EXP')
            ->firstOrFail();

        $response = $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson('/api/v1/applications', [
                'applicant_id' => $applicant->id,
                'credit_product_id' => $product->id,
                'requested_amount' => 450,
                'term_months' => 6,
                'purpose' => 'Capital para inventario de tienda',
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', LoanStatus::SUBMITTED->value);

        $appId = $response->json('data.id');
        $application = LoanApplication::withoutGlobalScopes()->with(['documents', 'workflowLogs'])->findOrFail($appId);

        $this->assertCount(3, $application->documents);
        $this->assertCount(1, $application->workflowLogs);

        Queue::assertPushed(EvaluateLoanRiskJob::class, fn ($job) => $job->loanApplicationId === $appId);
    }

    public function test_scoring_transitions_rejects_invalid_moves_and_disburses_atomically(): void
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

        // Create and run sync scoring
        $create = $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson('/api/v1/applications', [
                'applicant_id' => $applicant->id,
                'credit_product_id' => $product->id,
                'requested_amount' => 400,
                'term_months' => 6,
                'purpose' => 'Compra de insumos',
                'evaluate_sync' => true,
            ]);

        $create->assertCreated()
            ->assertJsonPath('data.status', LoanStatus::UNDER_REVIEW->value);

        $appId = $create->json('data.id');
        $this->assertNotNull($create->json('data.risk_score'));

        // Invalid transition: UNDER_REVIEW -> DISBURSED directly must fail (422)
        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson("/api/v1/applications/{$appId}/transition", [
                'to_status' => LoanStatus::DISBURSED->value,
            ])
            ->assertStatus(422);

        // Verify documents and approve
        $application = LoanApplication::withoutGlobalScopes()->with('documents')->findOrFail($appId);
        $workflow = app(LoanWorkflowService::class);
        foreach ($application->documents as $doc) {
            $workflow->verifyDocument($doc, DocumentStatus::VERIFIED);
        }

        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson("/api/v1/applications/{$appId}/transition", [
                'to_status' => LoanStatus::APPROVED->value,
                'comment' => 'Documentación completa y aprobada.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', LoanStatus::APPROVED->value);

        // Atomic disbursement succeeds once
        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson("/api/v1/applications/{$appId}/disburse", [
                'channel' => 'transferencia_inmediata',
                'destination_account' => 'CTA-99887766',
            ])
            ->assertCreated();

        // Double disbursement attempt must fail
        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson("/api/v1/applications/{$appId}/disburse", [
                'channel' => 'transferencia_inmediata',
                'destination_account' => 'CTA-99887766',
            ])
            ->assertStatus(422);

        $final = LoanApplication::withoutGlobalScopes()->with('disbursement')->findOrFail($appId);
        $this->assertSame(LoanStatus::DISBURSED, $final->status);
        $this->assertNotNull($final->disbursement);
    }

    public function test_cannot_approve_application_with_rejected_document(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $application = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', LoanStatus::UNDER_REVIEW->value)
            ->with('documents')
            ->firstOrFail();

        $workflow = app(LoanWorkflowService::class);
        $workflow->verifyDocument($application->documents->first(), DocumentStatus::REJECTED, null, 'Ilegible');

        $this->expectException(ValidationException::class);
        $workflow->transition($application, LoanStatus::APPROVED);
    }
}
