<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->tenant) {
            return redirect()->route('tenant.dashboard', Auth::user()->tenant);
        }

        $tenants = Tenant::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        return view('auth.login', [
            'tenants' => $tenants,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Ingresa tu correo electrónico.',
            'email.email' => 'El formato del correo electrónico no es válido.',
            'password.required' => 'Ingresa tu contraseña.',
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()
                ->withErrors(['email' => 'Las credenciales no coinciden con nuestros registros.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $user = Auth::user();
        $tenant = $user->tenant;

        if ($tenant) {
            return redirect()
                ->intended(route('tenant.dashboard', $tenant))
                ->with('success', "Bienvenido de nuevo, {$user->name}.");
        }

        return redirect()->intended(route('portal'));
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->tenant) {
            return redirect()->route('tenant.dashboard', Auth::user()->tenant);
        }

        $tenants = Tenant::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        return view('auth.register', [
            'tenants' => $tenants,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'tenant_id' => ['required', 'integer', Rule::exists('tenants', 'id')->where('is_active', true)],
            'role' => ['required', Rule::in([UserRole::ANALYST->value, UserRole::SUPERVISOR->value])],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Ingresa tu nombre completo.',
            'email.unique' => 'Este correo electrónico ya está registrado.',
            'tenant_id.required' => 'Selecciona una entidad financiera.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $user = User::create([
            'tenant_id' => $validated['tenant_id'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => $validated['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        $tenant = Tenant::findOrFail($validated['tenant_id']);

        return redirect()
            ->route('tenant.dashboard', $tenant)
            ->with('success', "Cuenta creada exitosamente. Bienvenido a {$tenant->name}.");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('portal')
            ->with('success', 'Sesión cerrada correctamente.');
    }
}
