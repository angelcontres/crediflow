<?php

namespace Tests\Feature\Tickets;

use App\Enums\LoanStatus;
use App\Models\LoanApplication;
use App\Models\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StateMachineTransitionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_loan_status_enum_enforces_allowed_transitions_and_terminal_states(): void
    {
        $this->assertTrue(LoanStatus::UNDER_REVIEW->canTransitionTo(LoanStatus::APPROVED));
        $this->assertFalse(LoanStatus::UNDER_REVIEW->canTransitionTo(LoanStatus::DISBURSED));

        foreach ([LoanStatus::DISBURSED, LoanStatus::REJECTED, LoanStatus::CANCELLED] as $terminal) {
            $this->assertTrue($terminal->isTerminal());
            $this->assertSame([], $terminal->allowedTransitions());
        }
    }

    public function test_api_transition_updates_status_timestamp_and_logs_duration(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $application = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', LoanStatus::UNDER_REVIEW->value)
            ->firstOrFail();

        // Illegal jump -> 422
        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson("/api/v1/applications/{$application->id}/transition", [
                'to_status' => LoanStatus::DISBURSED->value,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        // Valid transition -> 200
        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson("/api/v1/applications/{$application->id}/transition", [
                'to_status' => LoanStatus::APPROVED->value,
                'comment' => 'Aprobado en comité',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', LoanStatus::APPROVED->value);

        $application->refresh();
        $this->assertNotNull($application->status_changed_at);

        $lastLog = $application->workflowLogs()->latest('id')->first();
        $this->assertNotNull($lastLog);
        $this->assertSame(LoanStatus::UNDER_REVIEW->value, $lastLog->from_status);
        $this->assertSame(LoanStatus::APPROVED->value, $lastLog->to_status);
        $this->assertSame('Aprobado en comité', $lastLog->comment);
        $this->assertGreaterThanOrEqual(0, $lastLog->duration_seconds);
    }

    public function test_web_transition_redirects_with_flash_message(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $application = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', LoanStatus::UNDER_REVIEW->value)
            ->firstOrFail();

        $this->post("/t/fintech-rayo/applications/{$application->id}/transition", [
            'to_status' => LoanStatus::CANCELLED->value,
            'comment' => 'Cancelado por cliente',
        ])
            ->assertRedirect("/t/fintech-rayo/applications/{$application->id}")
            ->assertSessionHas('success');

        $this->assertSame(LoanStatus::CANCELLED, $application->fresh()->status);
    }
}
