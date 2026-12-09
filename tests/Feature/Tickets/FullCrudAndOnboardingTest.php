<?php

namespace Tests\Feature\Tickets;

use App\Enums\LoanStatus;
use App\Models\Applicant;
use App\Models\CreditProduct;
use App\Models\LoanApplication;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FullCrudAndOnboardingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_web_register_can_create_new_organization_tenant_and_admin(): void
    {
        $response = $this->post('/register', [
            'register_mode' => 'new_tenant',
            'organization_name' => 'Financiera Horizonte',
            'primary_color' => '#6366f1',
            'name' => 'Mateo Silva',
            'email' => 'mateo@horizonte.test',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertRedirect('/t/financiera-horizonte');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('tenants', [
            'slug' => 'financiera-horizonte',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'mateo@horizonte.test',
            'role' => 'admin',
        ]);
        $tenant = Tenant::where('slug', 'financiera-horizonte')->firstOrFail();
        $this->assertTrue(CreditProduct::withoutGlobalScopes()->where('tenant_id', $tenant->id)->exists());
    }

    public function test_api_register_creates_user_and_returns_bearer_token(): void
    {
        $res = $this->postJson('/api/v1/auth/register', [
            'name' => 'Lucia Paredes',
            'email' => 'lucia@fintech-rayo.test',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'tenant_slug' => 'fintech-rayo',
            'role' => 'analyst',
        ]);

        $res->assertCreated()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('tenant.slug', 'fintech-rayo');

        $token = $res->json('access_token');
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'lucia@fintech-rayo.test');
    }

    public function test_api_full_crud_for_users_applicants_products_and_applications(): void
    {
        // 1. Users CRUD
        $createUser = $this->actingAsTenant('fintech-rayo')
            ->postJson('/api/v1/users', [
                'name' => 'Nuevo Analista',
                'email' => 'nuevo.analista@fintech-rayo.test',
                'role' => 'analyst',
                'password' => 'secret1234',
            ])->assertCreated();

        $userId = $createUser->json('data.id');

        $this->actingAsTenant('fintech-rayo')
            ->putJson("/api/v1/users/{$userId}", [
                'name' => 'Analista Senior',
                'role' => 'supervisor',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Analista Senior');

        $this->actingAsTenant('fintech-rayo')
            ->deleteJson("/api/v1/users/{$userId}")
            ->assertOk();

        // 2. Credit Products CRUD
        $createProduct = $this->actingAsTenant('fintech-rayo')
            ->postJson('/api/v1/products', [
                'name' => 'Crédito Capital Rápido',
                'code' => 'RAYO-PRO',
                'min_amount' => 200,
                'max_amount' => 2000,
                'annual_interest_rate' => 19.5,
                'min_term_months' => 3,
                'max_term_months' => 18,
            ])->assertCreated();

        $productId = $createProduct->json('data.id');

        $this->actingAsTenant('fintech-rayo')
            ->putJson("/api/v1/products/{$productId}", [
                'name' => 'Crédito Capital Pro',
                'annual_interest_rate' => 18.0,
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Crédito Capital Pro');

        $this->actingAsTenant('fintech-rayo')
            ->deleteJson("/api/v1/products/{$productId}")
            ->assertOk();

        // 3. Applicants CRUD
        $createApplicant = $this->actingAsTenant('fintech-rayo')
            ->postJson('/api/v1/applicants', [
                'document_number' => '0999888777',
                'full_name' => 'Carlos Mendoza',
                'email' => 'carlos.m@example.com',
                'phone' => '0991234567',
                'monthly_income' => 1400,
                'monthly_expenses' => 450,
                'employment_type' => 'formal',
                'credit_history_months' => 36,
            ])->assertCreated();

        $applicantId = $createApplicant->json('data.id');

        $this->actingAsTenant('fintech-rayo')
            ->putJson("/api/v1/applicants/{$applicantId}", [
                'full_name' => 'Carlos Mendoza Vera',
                'monthly_income' => 1600,
            ])
            ->assertOk()
            ->assertJsonPath('data.full_name', 'Carlos Mendoza Vera');

        $this->actingAsTenant('fintech-rayo')
            ->deleteJson("/api/v1/applicants/{$applicantId}")
            ->assertOk();

        $this->assertSoftDeleted('applicants', ['id' => $applicantId]);

        // 4. Loan Application Update & SoftDelete
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $app = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', LoanStatus::UNDER_REVIEW->value)
            ->firstOrFail();

        $this->actingAsTenant('fintech-rayo')
            ->putJson("/api/v1/applications/{$app->id}", [
                'purpose' => 'Actualizado vía API PUT',
            ])
            ->assertOk()
            ->assertJsonPath('data.purpose', 'Actualizado vía API PUT');

        $this->actingAsTenant('fintech-rayo')
            ->deleteJson("/api/v1/applications/{$app->id}")
            ->assertOk();

        $this->assertSoftDeleted('loan_applications', ['id' => $app->id]);
    }

    public function test_web_crud_pages_render_and_persist_within_tenant(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $admin = User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->actingAs($admin);

        // Users Web CRUD
        $this->get('/t/fintech-rayo/users')->assertOk()->assertSee('Equipo y Usuarios');
        $this->post('/t/fintech-rayo/users', [
            'name' => 'Operador Web',
            'email' => 'operador.web@fintech-rayo.test',
            'role' => 'analyst',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertRedirect('/t/fintech-rayo/users');

        $createdUser = User::withoutGlobalScopes()->where('email', 'operador.web@fintech-rayo.test')->firstOrFail();
        $this->put("/t/fintech-rayo/users/{$createdUser->id}", [
            'name' => 'Operador Web Editado',
            'email' => 'operador.web@fintech-rayo.test',
            'role' => 'supervisor',
        ])->assertRedirect('/t/fintech-rayo/users');
        $this->delete("/t/fintech-rayo/users/{$createdUser->id}")->assertRedirect('/t/fintech-rayo/users');

        // Applicants Web CRUD
        $this->get('/t/fintech-rayo/applicants')->assertOk()->assertSee('Clientes (Solicitantes)');
        $this->post('/t/fintech-rayo/applicants', [
            'document_number' => '1722334455',
            'full_name' => 'Ana Torres',
            'email' => 'ana.torres@example.com',
            'monthly_income' => 1100,
            'monthly_expenses' => 300,
            'employment_type' => 'dependiente',
            'credit_history_months' => 18,
        ])->assertRedirect('/t/fintech-rayo/applicants');

        $createdApplicant = Applicant::withoutGlobalScopes()->where('document_number', '1722334455')->firstOrFail();
        $this->delete("/t/fintech-rayo/applicants/{$createdApplicant->id}")->assertRedirect('/t/fintech-rayo/applicants');

        // Products Web CRUD
        $this->get('/t/fintech-rayo/products')->assertOk()->assertSee('Productos de Crédito');
        $this->post('/t/fintech-rayo/products', [
            'name' => 'Micro Express Web',
            'code' => 'WEB-EXP',
            'min_amount' => 150,
            'max_amount' => 1500,
            'annual_interest_rate' => 20.5,
            'min_term_months' => 3,
            'max_term_months' => 12,
            'is_active' => '1',
        ])->assertRedirect('/t/fintech-rayo/products');

        $createdProduct = CreditProduct::withoutGlobalScopes()->where('code', 'WEB-EXP')->firstOrFail();
        $this->delete("/t/fintech-rayo/products/{$createdProduct->id}")->assertRedirect('/t/fintech-rayo/products');
    }
}
