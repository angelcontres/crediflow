<?php

namespace Tests\Feature\Tickets;

use App\Enums\LoanStatus;
use App\Models\LoanApplication;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AtomicDisbursementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_api_disbursement_succeeds_once_and_rejects_duplicates_and_invalid_states(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();

        // Non-approved application cannot be disbursed
        $underReview = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', LoanStatus::UNDER_REVIEW->value)
            ->firstOrFail();

        $this->actingAsTenant('fintech-rayo')
            ->postJson("/api/v1/applications/{$underReview->id}/disburse", [
                'channel' => 'ach',
                'destination_account' => 'CTA-111222',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        // Approved application disburses once with TXN-... reference
        $approved = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', LoanStatus::APPROVED->value)
            ->firstOrFail();

        // Invalid channel -> 422
        $this->actingAsTenant('fintech-rayo')
            ->postJson("/api/v1/applications/{$approved->id}/disburse", [
                'channel' => 'cripto_no_valido',
                'destination_account' => 'CTA-111222',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['channel']);

        $disburse = $this->actingAsTenant('fintech-rayo')
            ->postJson("/api/v1/applications/{$approved->id}/disburse", [
                'channel' => 'billetera_digital',
                'destination_account' => 'WALLET-9988',
            ])
            ->assertCreated();

        $this->assertStringStartsWith('TXN-', (string) $disburse->json('data.transaction_reference'));
        $this->assertSame(LoanStatus::DISBURSED, $approved->fresh()->status);

        // Second disbursement attempt -> 422
        $this->actingAsTenant('fintech-rayo')
            ->postJson("/api/v1/applications/{$approved->id}/disburse", [
                'channel' => 'billetera_digital',
                'destination_account' => 'WALLET-9988',
            ])
            ->assertStatus(422);
    }

    public function test_web_disbursement_redirects_with_transaction_reference(): void
    {
        $tenant = Tenant::where('slug', 'cooperativa-andes')->firstOrFail();
        $admin = User::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('role', 'admin')
            ->firstOrFail();

        $approved = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', LoanStatus::APPROVED->value)
            ->firstOrFail();

        $this->actingAs($admin)->post("/t/cooperativa-andes/applications/{$approved->id}/disburse", [
            'channel' => 'transferencia_inmediata',
            'destination_account' => 'ANDES-001122',
        ])
            ->assertRedirect("/t/cooperativa-andes/applications/{$approved->id}")
            ->assertSessionHas('success');

        $this->assertSame(LoanStatus::DISBURSED, $approved->fresh()->status);
    }
}
