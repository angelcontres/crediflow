<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebMvcTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_web_mvc_pages_render_successfully_and_isolate_tenants(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Fintech Rayo')
            ->assertSee('Cooperativa Andes')
            ->assertSee('MicroFinanzas Sol');

        $this->get('/t/fintech-rayo')
            ->assertOk()
            ->assertHeader('X-Response-Time-Ms')
            ->assertSee('Fintech Rayo');

        $this->get('/t/fintech-rayo/applications/create')
            ->assertOk()
            ->assertSee('Nueva Solicitud de Microcrédito');

        $rayo = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $rayoApp = LoanApplication::withoutGlobalScopes()
            ->where('tenant_id', $rayo->id)
            ->firstOrFail();

        $this->get("/t/fintech-rayo/applications/{$rayoApp->id}")
            ->assertOk()
            ->assertSee($rayoApp->reference_code);

        // Cross-tenant web access must return 404
        $this->get("/t/cooperativa-andes/applications/{$rayoApp->id}")
            ->assertNotFound();
    }
}
