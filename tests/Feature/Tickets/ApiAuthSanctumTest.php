<?php

namespace Tests\Feature\Tickets;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthSanctumTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_protected_api_endpoints_require_bearer_token_and_return_401(): void
    {
        $this->withHeaders(['X-Tenant' => 'fintech-rayo'])
            ->getJson('/api/v1/applications')
            ->assertUnauthorized();

        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_login_issues_bearer_token_and_auto_resolves_tenant_from_token(): void
    {
        $tenant = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $user = User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();

        // Invalid password returns 401
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertUnauthorized();

        // Valid login issues Sanctum Bearer token
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'phpunit-runner',
        ]);

        $login->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonPath('tenant.slug', 'fintech-rayo');

        $token = $login->json('access_token');
        $this->assertNotEmpty($token);

        // Request with ONLY Authorization: Bearer (no X-Tenant header) auto-resolves tenant from token
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonPath('tenant.slug', 'fintech-rayo');

        $apps = $this->withToken($token)
            ->getJson('/api/v1/applications');

        $apps->assertOk();
        foreach ($apps->json('data') as $row) {
            $this->assertSame($tenant->id, $row['tenant_id']);
        }
    }

    public function test_cross_tenant_header_with_valid_token_is_rejected_with_403(): void
    {
        $rayo = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $rayoUser = User::withoutGlobalScopes()->where('tenant_id', $rayo->id)->firstOrFail();

        $token = $rayoUser->createToken('test-token')->plainTextToken;

        $this->withToken($token)
            ->withHeaders(['X-Tenant' => 'cooperativa-andes'])
            ->getJson('/api/v1/applications')
            ->assertForbidden();
    }

    public function test_logout_revokes_current_bearer_token(): void
    {
        $rayo = Tenant::where('slug', 'fintech-rayo')->firstOrFail();
        $rayoUser = User::withoutGlobalScopes()->where('tenant_id', $rayo->id)->firstOrFail();

        $token = $rayoUser->createToken('logout-test')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
