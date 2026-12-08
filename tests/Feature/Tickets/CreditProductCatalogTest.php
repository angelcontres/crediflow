<?php

namespace Tests\Feature\Tickets;

use App\Models\CreditProduct;
use App\Models\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_api_products_returns_only_active_products_for_active_tenant(): void
    {
        $rayo = Tenant::where('slug', 'fintech-rayo')->firstOrFail();

        CreditProduct::withoutGlobalScopes()->create([
            'tenant_id' => $rayo->id,
            'name' => 'Producto Descontinuado',
            'code' => 'RAYO-OLD',
            'min_amount' => 100,
            'max_amount' => 500,
            'min_term_months' => 3,
            'max_term_months' => 6,
            'annual_interest_rate' => 24.0,
            'is_active' => false,
        ]);

        $response = $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->getJson('/api/v1/products');

        $response->assertOk();

        $items = collect($response->json('data'));
        $this->assertTrue($items->every(fn (array $p) => $p['tenant_id'] === $rayo->id && $p['is_active'] === true));
        $this->assertFalse($items->contains('code', 'RAYO-OLD'));
    }

    public function test_web_create_page_lists_only_active_products_for_tenant(): void
    {
        $rayo = Tenant::where('slug', 'fintech-rayo')->firstOrFail();

        CreditProduct::withoutGlobalScopes()->create([
            'tenant_id' => $rayo->id,
            'name' => 'Producto Oculto Web',
            'code' => 'RAYO-HIDE',
            'min_amount' => 100,
            'max_amount' => 500,
            'min_term_months' => 3,
            'max_term_months' => 6,
            'annual_interest_rate' => 24.0,
            'is_active' => false,
        ]);

        $this->get('/t/fintech-rayo/applications/create')
            ->assertOk()
            ->assertDontSee('Producto Oculto Web');
    }
}
