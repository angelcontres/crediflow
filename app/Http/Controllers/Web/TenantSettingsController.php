<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class TenantSettingsController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function edit(Tenant $tenant): View
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;

        return view('settings.edit', [
            'tenant' => $activeTenant,
            'allTenants' => Tenant::query()->where('is_active', true)->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'primary_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'min_credit_score' => ['required', 'integer', 'min:300', 'max:850'],
            'auto_approve_max_amount' => ['required', 'numeric', 'min:50', 'max:50000'],
            'currency' => ['required', 'string', 'in:USD,EUR,MXN,COP,PEN'],
        ]);

        $settings = $activeTenant->settings ?? [];
        $settings['min_credit_score'] = (int) $validated['min_credit_score'];
        $settings['auto_approve_max_amount'] = (float) $validated['auto_approve_max_amount'];
        $settings['currency'] = $validated['currency'];

        $activeTenant->update([
            'name' => $validated['name'],
            'primary_color' => $validated['primary_color'],
            'settings' => $settings,
        ]);

        Cache::forget("tenant:slug:{$activeTenant->slug}");
        Cache::forget("tenant:id:{$activeTenant->id}");
        Cache::forget("tenant:{$activeTenant->id}:metrics");

        return redirect()
            ->route('tenant.settings.edit', $activeTenant)
            ->with('success', 'Configuración White-Label y políticas de riesgo actualizadas en tiempo real.');
    }
}
