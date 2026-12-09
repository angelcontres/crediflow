<?php

namespace Tests\Feature\Tickets;

use App\Models\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_page_renders_and_authenticates_seeded_user(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Iniciar Sesión')
            ->assertSee('admin@fintech-rayo.test');

        $this->post('/login', [
            'email' => 'admin@fintech-rayo.test',
            'password' => 'password',
        ])->assertRedirect('/t/fintech-rayo');

        $this->assertAuthenticated();
    }

    public function test_register_creates_user_and_redirects_to_tenant_dashboard(): void
    {
        $tenant = Tenant::where('slug', 'cooperativa-andes')->firstOrFail();

        $this->get('/register')
            ->assertOk()
            ->assertSee('Crear Cuenta');

        $this->post('/register', [
            'name' => 'Valeria Castro',
            'email' => 'valeria@cooperativa-andes.test',
            'tenant_id' => $tenant->id,
            'role' => 'analyst',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertRedirect('/t/cooperativa-andes');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'valeria@cooperativa-andes.test',
            'tenant_id' => $tenant->id,
        ]);
    }

    public function test_logout_clears_session_and_redirects_to_portal(): void
    {
        $this->post('/login', [
            'email' => 'admin@fintech-rayo.test',
            'password' => 'password',
        ]);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }
}
