<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Applicant;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApplicantController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(Request $request, Tenant $tenant): View
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $search = trim((string) $request->query('q', ''));

        $applicants = Applicant::query()
            ->withCount('loanApplications')
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('full_name', 'like', "%{$search}%")
                ->orWhere('document_number', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('applicants.index', [
            'tenant' => $activeTenant,
            'allTenants' => Tenant::query()->where('is_active', true)->orderBy('id')->get(),
            'applicants' => $applicants,
            'search' => $search,
        ]);
    }

    public function store(Request $request, Tenant $tenant): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;

        $validated = $request->validate([
            'document_number' => [
                'required',
                'string',
                'max:40',
                Rule::unique('applicants', 'document_number')->where(fn ($q) => $q->where('tenant_id', $activeTenant->id)),
            ],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'monthly_income' => ['required', 'numeric', 'min:100'],
            'monthly_expenses' => ['required', 'numeric', 'min:0'],
            'employment_type' => ['required', 'string', Rule::in(['formal', 'dependiente', 'independiente', 'informal'])],
            'credit_history_months' => ['required', 'integer', 'min:0', 'max:600'],
        ]);

        Applicant::create($validated);

        return redirect()
            ->route('tenant.applicants.index', $activeTenant)
            ->with('success', "Cliente {$validated['full_name']} registrado correctamente.");
    }

    public function update(Request $request, Tenant $tenant, int $applicant): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $model = Applicant::query()->findOrFail($applicant);

        $validated = $request->validate([
            'document_number' => [
                'required',
                'string',
                'max:40',
                Rule::unique('applicants', 'document_number')
                    ->where(fn ($q) => $q->where('tenant_id', $activeTenant->id))
                    ->ignore($model->id),
            ],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'monthly_income' => ['required', 'numeric', 'min:100'],
            'monthly_expenses' => ['required', 'numeric', 'min:0'],
            'employment_type' => ['required', 'string', Rule::in(['formal', 'dependiente', 'independiente', 'informal'])],
            'credit_history_months' => ['required', 'integer', 'min:0', 'max:600'],
        ]);

        $model->update($validated);

        return redirect()
            ->route('tenant.applicants.index', $activeTenant)
            ->with('success', "Cliente {$model->full_name} actualizado correctamente.");
    }

    public function destroy(Tenant $tenant, int $applicant): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $model = Applicant::query()->findOrFail($applicant);
        $name = $model->full_name;
        $model->delete();

        return redirect()
            ->route('tenant.applicants.index', $activeTenant)
            ->with('success', "Cliente {$name} eliminado correctamente.");
    }
}
