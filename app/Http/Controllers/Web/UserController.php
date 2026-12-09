<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(Request $request, Tenant $tenant): View
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'tenant' => $activeTenant,
            'allTenants' => Tenant::query()->where('is_active', true)->orderBy('id')->get(),
            'users' => $users,
            'roles' => UserRole::cases(),
            'search' => $search,
        ]);
    }

    public function store(Request $request, Tenant $tenant): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_column(UserRole::cases(), 'value'))],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::create([
            'tenant_id' => $activeTenant->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => $validated['password'],
        ]);

        return redirect()
            ->route('tenant.users.index', $activeTenant)
            ->with('success', "Usuario {$validated['name']} creado correctamente.");
    }

    public function update(Request $request, Tenant $tenant, int $user): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $model = User::query()->findOrFail($user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($model->id)],
            'role' => ['required', Rule::in(array_column(UserRole::cases(), 'value'))],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $model->update($validated);

        return redirect()
            ->route('tenant.users.index', $activeTenant)
            ->with('success', "Usuario {$model->name} actualizado correctamente.");
    }

    public function destroy(Request $request, Tenant $tenant, int $user): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $model = User::query()->findOrFail($user);

        if ($request->user() && $request->user()->id === $model->id) {
            return redirect()
                ->route('tenant.users.index', $activeTenant)
                ->withErrors(['user' => 'No puedes eliminar tu propio usuario mientras tienes la sesión activa.']);
        }

        $name = $model->name;
        $model->tokens()->delete();
        $model->delete();

        return redirect()
            ->route('tenant.users.index', $activeTenant)
            ->with('success', "Usuario {$name} eliminado correctamente.");
    }
}
