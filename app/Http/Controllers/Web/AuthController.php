<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\CreditProduct;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAfterAuth(Auth::user());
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

        if ($tenant && ! $tenant->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'La entidad financiera asociada a tu cuenta está inactiva.'])
                ->onlyInput('email');
        }

        return $this->redirectAfterAuth($user, "Bienvenido de nuevo, {$user->name}.");
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectAfterAuth(Auth::user());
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
        $mode = $request->input('register_mode', 'existing');

        if ($mode === 'client') {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'document_number' => ['required', 'string', 'max:40'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ], [
                'name.required' => 'Ingresa tu nombre completo.',
                'document_number.required' => 'Ingresa tu número de cédula o documento.',
                'email.unique' => 'Este correo electrónico ya está registrado.',
                'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
                'password.confirmed' => 'Las contraseñas no coinciden.',
            ]);

            $user = User::create([
                'tenant_id' => null,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'document_number' => trim($validated['document_number']),
                'role' => UserRole::CLIENT->value,
                'password' => $validated['password'],
            ]);

            Auth::login($user);
            $request->session()->regenerate();

            return redirect()
                ->route('client.dashboard')
                ->with('success', "¡Cuenta personal creada! Bienvenido a tu portal de microcréditos, {$user->name}.");
        }

        if ($mode === 'new_tenant') {
            $validated = $request->validate([
                'organization_name' => ['required', 'string', 'min:3', 'max:120'],
                'primary_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ], [
                'organization_name.required' => 'Ingresa el nombre de tu organización o financiera.',
                'name.required' => 'Ingresa tu nombre completo.',
                'email.unique' => 'Este correo electrónico ya está registrado.',
                'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
                'password.confirmed' => 'Las contraseñas no coinciden.',
            ]);

            [$tenant, $user] = DB::transaction(function () use ($validated): array {
                $baseSlug = Str::slug($validated['organization_name']) ?: 'org';
                $slug = $baseSlug;
                $suffix = 1;
                while (Tenant::where('slug', $slug)->exists()) {
                    $slug = "{$baseSlug}-{$suffix}";
                    $suffix++;
                }

                $tenant = Tenant::create([
                    'name' => $validated['organization_name'],
                    'slug' => $slug,
                    'primary_color' => $validated['primary_color'] ?: '#10b981',
                    'is_active' => true,
                    'settings' => [
                        'min_credit_score' => 560,
                        'auto_approve_max_amount' => 1000,
                        'currency' => 'USD',
                    ],
                ]);

                CreditProduct::create([
                    'tenant_id' => $tenant->id,
                    'name' => 'Microcrédito Express',
                    'code' => strtoupper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $slug) ?: 'ORG', 0, 4)).'-01',
                    'min_amount' => 100,
                    'max_amount' => 3000,
                    'annual_interest_rate' => 21.5,
                    'min_term_months' => 3,
                    'max_term_months' => 24,
                    'is_active' => true,
                ]);

                $user = User::create([
                    'tenant_id' => $tenant->id,
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'role' => UserRole::ADMIN->value,
                    'password' => $validated['password'],
                ]);

                return [$tenant, $user];
            });

            Auth::login($user);
            $request->session()->regenerate();

            return redirect()
                ->route('tenant.dashboard', $tenant)
                ->with('success', "Organización {$tenant->name} creada exitosamente. ¡Bienvenido!");
        }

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

    private function redirectAfterAuth(User $user, ?string $message = null): RedirectResponse
    {
        if ($user->isClient()) {
            $redirect = redirect()->intended(route('client.dashboard'));

            return $message ? $redirect->with('success', $message) : $redirect;
        }

        if ($user->tenant) {
            $redirect = redirect()->intended(route('tenant.dashboard', $user->tenant));

            return $message ? $redirect->with('success', $message) : $redirect;
        }

        return redirect()->intended(route('client.dashboard'));
    }
}
