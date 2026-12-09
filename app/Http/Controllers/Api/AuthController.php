<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    /**
     * Registers a new user under an active tenant and issues a Sanctum Bearer token.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'tenant_slug' => ['required', 'string', Rule::exists('tenants', 'slug')->where('is_active', true)],
            'role' => ['nullable', Rule::in([UserRole::ANALYST->value, UserRole::SUPERVISOR->value])],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $tenant = Tenant::query()
            ->where('slug', $validated['tenant_slug'])
            ->where('is_active', true)
            ->firstOrFail();

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'] ?? UserRole::ANALYST->value,
            'password' => $validated['password'],
        ]);

        $deviceName = $validated['device_name'] ?? 'api-register';
        $token = $user->createToken($deviceName, ['tenant:'.$tenant->slug])->plainTextToken;

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->value,
                'tenant_id' => $user->tenant_id,
            ],
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
            ],
        ], 201);
    }

    /**
     * Issues a stateless Bearer token (Laravel Sanctum) scoped to the user's tenant.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::withoutGlobalScopes()
            ->where('email', $credentials['email'])
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Credenciales inválidas.',
            ], 401);
        }

        $tenant = $user->tenant_id
            ? Tenant::query()->where('id', $user->tenant_id)->where('is_active', true)->first()
            : null;

        if (! $tenant) {
            return response()->json([
                'message' => 'La entidad financiera asociada al usuario está inactiva o no existe.',
            ], 403);
        }

        $deviceName = $credentials['device_name'] ?? 'api-client';
        $token = $user->createToken($deviceName, ['tenant:'.$tenant->slug])->plainTextToken;

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->value,
                'tenant_id' => $user->tenant_id,
            ],
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
            ],
        ]);
    }

    /**
     * Returns the authenticated user and active tenant resolved from the Bearer token.
     */
    public function me(Request $request, TenantContext $tenantContext): JsonResponse
    {
        $user = $request->user();
        $tenant = $tenantContext->get();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->value,
                'tenant_id' => $user->tenant_id,
            ],
            'tenant' => $tenant ? [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
            ] : null,
        ]);
    }

    /**
     * Revokes the current Sanctum Bearer token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Token revocado correctamente.',
        ]);
    }
}
