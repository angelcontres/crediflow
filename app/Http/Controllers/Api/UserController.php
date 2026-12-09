<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(): JsonResponse
    {
        $users = User::query()
            ->latest('id')
            ->paginate(20);

        return response()->json($users);
    }

    public function store(Request $request): JsonResponse
    {
        $tenant = $this->tenantContext->get();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_column(UserRole::cases(), 'value'))],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => $validated['password'],
        ]);

        return response()->json([
            'data' => $user,
        ], 201);
    }

    public function show(int $user): JsonResponse
    {
        $model = User::query()->findOrFail($user);

        return response()->json([
            'data' => $model,
        ]);
    }

    public function update(Request $request, int $user): JsonResponse
    {
        $model = User::query()->findOrFail($user);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($model->id)],
            'role' => ['sometimes', 'required', Rule::in(array_column(UserRole::cases(), 'value'))],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $model->update($validated);

        return response()->json([
            'data' => $model->fresh(),
        ]);
    }

    public function destroy(Request $request, int $user): JsonResponse
    {
        $model = User::query()->findOrFail($user);

        if ($request->user() && $request->user()->id === $model->id) {
            return response()->json([
                'message' => 'No puedes eliminar tu propio usuario autenticado.',
            ], 422);
        }

        $model->tokens()->delete();
        $model->delete();

        return response()->json([
            'message' => 'Usuario eliminado correctamente.',
        ]);
    }
}
