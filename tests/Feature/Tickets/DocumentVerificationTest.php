<?php

namespace Tests\Feature\Tickets;

use App\Enums\DocumentStatus;
use App\Enums\LoanStatus;
use App\Models\LoanApplication;
use App\Models\Tenant;
use App\Services\LoanWorkflowService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DocumentVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_web_document_verification_sets_and_clears_timestamps_and_notes(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $application = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', LoanStatus::UNDER_REVIEW->value)
            ->with('documents')
            ->firstOrFail();

        $doc = $application->documents->first();

        $this->post("/t/fintech-rayo/applications/{$application->id}/documents/{$doc->id}", [
            'status' => DocumentStatus::VERIFIED->value,
            'notes' => 'Cédula legible y vigente',
        ])->assertRedirect("/t/fintech-rayo/applications/{$application->id}");

        $doc->refresh();
        $this->assertSame(DocumentStatus::VERIFIED, $doc->status);
        $this->assertNotNull($doc->verified_at);
        $this->assertSame('Cédula legible y vigente', $doc->notes);

        // Resetting to pending clears verified_at and verified_by
        $this->post("/t/fintech-rayo/applications/{$application->id}/documents/{$doc->id}", [
            'status' => DocumentStatus::PENDING->value,
            'notes' => 'Revisión reiniciada',
        ])->assertRedirect("/t/fintech-rayo/applications/{$application->id}");

        $doc->refresh();
        $this->assertSame(DocumentStatus::PENDING, $doc->status);
        $this->assertNull($doc->verified_at);
        $this->assertNull($doc->verified_by);
    }

    public function test_cannot_modify_document_on_terminal_application_or_cross_tenant(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $terminalApp = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereIn('status', [LoanStatus::DISBURSED->value, LoanStatus::REJECTED->value])
            ->with('documents')
            ->firstOrFail();

        $doc = $terminalApp->documents->first();

        // Cross-tenant web update -> 404
        $this->post("/t/cooperativa-andes/applications/{$terminalApp->id}/documents/{$doc->id}", [
            'status' => DocumentStatus::VERIFIED->value,
        ])->assertNotFound();

        // Terminal application -> validation error
        $this->post("/t/fintech-rayo/applications/{$terminalApp->id}/documents/{$doc->id}", [
            'status' => DocumentStatus::VERIFIED->value,
        ])->assertSessionHasErrors(['status']);

        $this->expectException(ValidationException::class);
        app(LoanWorkflowService::class)->verifyDocument($doc, DocumentStatus::VERIFIED);
    }
}
