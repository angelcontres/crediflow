<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CreditProduct;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CreditProductController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(Tenant $tenant): View
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;

        $products = CreditProduct::query()
            ->withCount('loanApplications')
            ->orderByDesc('is_active')
            ->orderBy('min_amount')
            ->get();

        return view('products.index', [
            'tenant' => $activeTenant,
            'allTenants' => Tenant::query()->where('is_active', true)->orderBy('id')->get(),
            'products' => $products,
        ]);
    }

    public function store(Request $request, Tenant $tenant): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('credit_products', 'code')->where(fn ($q) => $q->where('tenant_id', $activeTenant->id)),
            ],
            'min_amount' => ['required', 'numeric', 'min:50'],
            'max_amount' => ['required', 'numeric', 'gt:min_amount'],
            'annual_interest_rate' => ['required', 'numeric', 'min:1', 'max:120'],
            'min_term_months' => ['required', 'integer', 'min:1', 'max:120'],
            'max_term_months' => ['required', 'integer', 'gte:min_term_months', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        CreditProduct::create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('tenant.products.index', $activeTenant)
            ->with('success', "Producto {$validated['name']} creado correctamente.");
    }

    public function update(Request $request, Tenant $tenant, int $product): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $model = CreditProduct::query()->findOrFail($product);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('credit_products', 'code')
                    ->where(fn ($q) => $q->where('tenant_id', $activeTenant->id))
                    ->ignore($model->id),
            ],
            'min_amount' => ['required', 'numeric', 'min:50'],
            'max_amount' => ['required', 'numeric', 'gt:min_amount'],
            'annual_interest_rate' => ['required', 'numeric', 'min:1', 'max:120'],
            'min_term_months' => ['required', 'integer', 'min:1', 'max:120'],
            'max_term_months' => ['required', 'integer', 'gte:min_term_months', 'max:120'],
        ]);

        $model->update([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('tenant.products.index', $activeTenant)
            ->with('success', "Producto {$model->name} actualizado correctamente.");
    }

    public function destroy(Tenant $tenant, int $product): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $model = CreditProduct::query()->findOrFail($product);

        if ($model->loanApplications()->exists()) {
            return redirect()
                ->route('tenant.products.index', $activeTenant)
                ->withErrors(['product' => 'No se puede eliminar un producto con solicitudes asociadas. Desactívalo en su lugar.']);
        }

        $name = $model->name;
        $model->delete();

        return redirect()
            ->route('tenant.products.index', $activeTenant)
            ->with('success', "Producto {$name} eliminado correctamente.");
    }
}
