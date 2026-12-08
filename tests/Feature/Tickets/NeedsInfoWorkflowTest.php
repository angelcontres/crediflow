<?php

namespace Tests\Feature\Tickets;

use App\Enums\LoanStatus;
use App\Models\LoanApplication;
use App\Models\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NeedsInfoWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_under_review_can_move_to_needs_info_and_return_to_under_review(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $application = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', LoanStatus::UNDER_REVIEW->value)
            ->firstOrFail();

        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson("/api/v1/applications/{$application->id}/transition", [
                'to_status' => LoanStatus::NEEDS_INFO->value,
                'comment' => 'Falta extracto bancario legible',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', LoanStatus::NEEDS_INFO->value);

        // Cannot jump from needs_info directly to approved
        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson("/api/v1/applications/{$application->id}/transition", [
                'to_status' => LoanStatus::APPROVED->value,
            ])
            ->assertStatus(422);

        // Web detail view renders only allowed transitions (under_review, cancelled)
        $this->get("/t/fintech-rayo/applications/{$application->id}")
            ->assertOk()
            ->assertSee('value="under_review"', false)
            ->assertSee('value="cancelled"', false)
            ->assertDontSee('value="approved"', false);

        // Return to under_review
        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson("/api/v1/applications/{$application->id}/transition", [
                'to_status' => LoanStatus::UNDER_REVIEW->value,
                'comment' => 'Documento subsanado',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', LoanStatus::UNDER_REVIEW->value);
    }

    public function test_pending_approval_can_move_to_needs_info_and_then_cancelled(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $application = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', LoanStatus::PENDING_APPROVAL->value)
            ->firstOrFail();

        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson("/api/v1/applications/{$application->id}/transition", [
                'to_status' => LoanStatus::NEEDS_INFO->value,
                'comment' => 'Comité solicita soporte adicional',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', LoanStatus::NEEDS_INFO->value);

        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson("/api/v1/applications/{$application->id}/transition", [
                'to_status' => LoanStatus::CANCELLED->value,
                'comment' => 'Cliente desistió',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', LoanStatus::CANCELLED->value);
    }
}
