<?php

namespace Tests\Feature\Tickets;

use App\Models\Applicant;
use App\Models\CreditProduct;
use App\Models\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicantRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_api_lists_and_creates_applicants_with_tenant_scoped_uniqueness(): void
    {
        $rayo = Tenant::where('slug', 'fintech-rayo')->firstOrFail();

        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->getJson('/api/v1/applicants')
            ->assertOk()
            ->assertJsonPath('data.0.tenant_id', $rayo->id);

        $payload = [
            'document_number' => 'DOC-999999',
            'full_name' => 'Ana Torres',
            'email' => 'ana@example.com',
            'phone' => '555-0100',
            'monthly_income' => 1500,
            'monthly_expenses' => 400,
            'employment_type' => 'formal',
            'credit_history_months' => 24,
        ];

        // Create in fintech-rayo -> 201
        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson('/api/v1/applicants', $payload)
            ->assertCreated()
            ->assertJsonPath('data.document_number', 'DOC-999999');

        // Duplicate in fintech-rayo -> 422
        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->postJson('/api/v1/applicants', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['document_number']);

        // Same document_number in cooperativa-andes -> 201
        $this->withHeaders(['X-Tenant' => 'cooperativa-andes'])
            ->postJson('/api/v1/applicants', $payload)
            ->assertCreated()
            ->assertJsonPath('data.document_number', 'DOC-999999');
    }

    public function test_web_inline_applicant_creation_is_atomic_with_application_creation(): void
    {
        $rayo = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $product = CreditProduct::withoutGlobalScopes()
            ->where('tenant_id', $rayo->id)
            ->where('code', 'RAYO-EXP')
            ->firstOrFail();

        // Out-of-range amount must roll back inline applicant creation
        $this->post('/t/fintech-rayo/applications', [
            'applicant_mode' => 'new',
            'document_number' => 'ROLLBACK-001',
            'full_name' => 'Carlos Rollback',
            'email' => 'carlos@example.com',
            'monthly_income' => 1200,
            'monthly_expenses' => 300,
            'employment_type' => 'formal',
            'credit_history_months' => 18,
            'credit_product_id' => $product->id,
            'requested_amount' => 999999,
            'term_months' => $product->min_term_months,
            'purpose' => 'Prueba rollback',
        ])->assertSessionHasErrors(['requested_amount']);

        $this->assertDatabaseMissing('applicants', [
            'tenant_id' => $rayo->id,
            'document_number' => 'ROLLBACK-001',
        ]);

        // Valid inline creation persists both applicant and application
        $this->post('/t/fintech-rayo/applications', [
            'applicant_mode' => 'new',
            'document_number' => 'INLINE-001',
            'full_name' => 'Lucia Inline',
            'email' => 'lucia@example.com',
            'monthly_income' => 1200,
            'monthly_expenses' => 300,
            'employment_type' => 'formal',
            'credit_history_months' => 18,
            'credit_product_id' => $product->id,
            'requested_amount' => $product->min_amount,
            'term_months' => $product->min_term_months,
            'purpose' => 'Capital de trabajo',
        ])->assertRedirect();

        $this->assertDatabaseHas('applicants', [
            'tenant_id' => $rayo->id,
            'document_number' => 'INLINE-001',
        ]);
    }
}
