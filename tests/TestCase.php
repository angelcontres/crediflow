<?php

namespace Tests;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        foreach ([
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => ':memory:',
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
        ] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        return parent::createApplication();
    }

    /**
     * Authenticates a user of the given tenant and role via Sanctum and attaches the X-Tenant header.
     */
    protected function actingAsTenant(string $slug, string $role = 'admin'): static
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        $user = User::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('role', $role)
            ->first()
            ?? User::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->firstOrFail();

        Sanctum::actingAs($user);

        return $this->withHeaders(['X-Tenant' => $slug]);
    }
}
