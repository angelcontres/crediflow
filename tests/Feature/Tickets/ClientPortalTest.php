<?php

namespace Tests\Feature\Tickets;

use App\Enums\UserRole;
use App\Models\CreditProduct;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_user_can_register_as_standalone_client_without_tenant_and_view_dashboard(): void
    {
        $response = $this->post('/register', [
            'register_mode' => 'client',
            'name' => 'Diego Client',
            'document_number' => '17234011201',
            'email' => 'diego.client@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertRedirect('/mi-cuenta');
        $this->assertAuthenticated();

        $user = User::withoutGlobalScopes()->where('email', 'diego.client@example.com')->firstOrFail();
        $this->assertNull($user->tenant_id);
        $this->assertSame(UserRole::CLIENT, $user->role);

        // Sees linked microcredits & payment schedule across tenants via document_number
        $this->get('/mi-cuenta')
            ->assertOk()
            ->assertSee('Hola, Diego Client')
            ->assertSee('Historial y Cronograma de Pagos')
            ->assertSee('CF-RAYO-01');
    }

    public function test_seeded_demo_client_logs_in_directly_to_client_portal_and_can_apply(): void
    {
        $this->post('/login', [
            'email' => 'cliente@crediflow.test',
            'password' => 'password',
        ])->assertRedirect('/mi-cuenta');

        $this->get('/mi-cuenta')
            ->assertOk()
            ->assertSee('Camila Mendoza')
            ->assertSee('SIN TENANT FIJO')
            ->assertSee('Historial y Cronograma de Pagos');

        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $product = CreditProduct::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->firstOrFail();

        $this->post('/mi-cuenta/solicitar', [
            'tenant_id' => $tenant->id,
            'credit_product_id' => $product->id,
            'document_number' => '17234011201',
            'phone' => '0991122334',
            'monthly_income' => 1600,
            'monthly_expenses' => 500,
            'employment_type' => 'formal',
            'credit_history_months' => 40,
            'requested_amount' => 600,
            'term_months' => 6,
            'purpose' => 'Expansión desde mi portal personal',
        ])->assertRedirect();

        $this->put('/mi-cuenta/perfil', [
            'name' => 'Camila Mendoza VIP',
            'document_number' => '17234011201',
        ])->assertRedirect('/mi-cuenta');

        $this->assertDatabaseHas('users', [
            'email' => 'cliente@crediflow.test',
            'name' => 'Camila Mendoza VIP',
            'tenant_id' => null,
        ]);
    }
}
