<?php

namespace Tests\Feature\Tickets;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QaSmokeSuiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_end_to_end_http_smoke_suite_across_web_and_api_endpoints(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Response-Time-Ms');

        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertHeader('X-Response-Time-Ms')
            ->assertJsonPath('status', 'healthy');

        $this->getJson('/api/v1/tenants')
            ->assertOk()
            ->assertHeader('X-Response-Time-Ms')
            ->assertJsonCount(3, 'data');

        foreach (['fintech-rayo', 'cooperativa-andes', 'microfinanzas-sol'] as $slug) {
            $this->get("/t/{$slug}")
                ->assertOk()
                ->assertHeader('X-Response-Time-Ms');

            $this->withHeaders(['X-Tenant' => $slug])
                ->getJson('/api/v1/products')
                ->assertOk()
                ->assertHeader('X-Response-Time-Ms');

            $this->withHeaders(['X-Tenant' => $slug])
                ->getJson('/api/v1/applicants')
                ->assertOk()
                ->assertHeader('X-Response-Time-Ms');

            $this->withHeaders(['X-Tenant' => $slug])
                ->getJson('/api/v1/applications')
                ->assertOk()
                ->assertHeader('X-Response-Time-Ms');

            $this->withHeaders(['X-Tenant' => $slug])
                ->getJson('/api/v1/metrics')
                ->assertOk()
                ->assertHeader('X-Response-Time-Ms');
        }
    }
}
