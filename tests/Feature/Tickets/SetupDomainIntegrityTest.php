<?php

namespace Tests\Feature\Tickets;

use App\Enums\DocumentStatus;
use App\Enums\LoanStatus;
use App\Enums\RiskTier;
use App\Enums\UserRole;
use App\Models\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SetupDomainIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_eight_domain_tables_and_key_columns_exist(): void
    {
        $expectedTables = [
            'tenants',
            'users',
            'applicants',
            'credit_products',
            'loan_applications',
            'application_documents',
            'disbursements',
            'workflow_logs',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }

        $this->assertTrue(Schema::hasColumns('users', ['tenant_id', 'role']));
        $this->assertTrue(Schema::hasColumns('applicants', ['tenant_id', 'document_number']));
        $this->assertTrue(Schema::hasColumns('disbursements', ['loan_application_id', 'transaction_reference']));
        $this->assertTrue(Schema::hasColumns('workflow_logs', ['loggable_type', 'loggable_id', 'from_status', 'to_status']));
    }

    public function test_domain_enums_expose_expected_cases_and_labels(): void
    {
        $this->assertCount(9, LoanStatus::cases());
        $this->assertSame('Recibida', LoanStatus::SUBMITTED->label());
        $this->assertSame('Desembolsada', LoanStatus::DISBURSED->label());

        $this->assertCount(3, RiskTier::cases());
        $this->assertCount(3, DocumentStatus::cases());
        $this->assertCount(4, UserRole::cases());
    }

    public function test_database_seeder_populates_three_active_tenants(): void
    {
        $this->seed(DatabaseSeeder::class);

        $slugs = Tenant::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->pluck('slug')
            ->all();

        $this->assertSame(['fintech-rayo', 'cooperativa-andes', 'microfinanzas-sol'], $slugs);
    }
}
