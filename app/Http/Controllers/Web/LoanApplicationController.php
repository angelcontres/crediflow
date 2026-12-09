<?php

namespace App\Http\Controllers\Web;

use App\Enums\DocumentStatus;
use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\DisburseLoanApplicationRequest;
use App\Http\Requests\TransitionLoanApplicationRequest;
use App\Http\Requests\UpdateDocumentStatusRequest;
use App\Jobs\EvaluateLoanRiskJob;
use App\Models\Applicant;
use App\Models\ApplicationDocument;
use App\Models\CreditProduct;
use App\Models\LoanApplication;
use App\Models\Tenant;
use App\Services\LoanCalculator;
use App\Services\LoanWorkflowService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LoanApplicationController extends Controller
{
    public function __construct(
        private readonly LoanWorkflowService $workflow,
        private readonly TenantContext $tenantContext,
    ) {}

    public function create(Tenant $tenant): View
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;

        return view('applications.create', [
            'tenant' => $activeTenant,
            'allTenants' => Tenant::query()->where('is_active', true)->orderBy('id')->get(),
            'applicants' => Applicant::query()->orderBy('full_name')->get(),
            'products' => CreditProduct::query()->active()->orderBy('min_amount')->get(),
        ]);
    }

    public function store(Request $request, Tenant $tenant): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $applicantMode = $request->input('applicant_mode', 'existing');

        $loanData = $request->validate([
            'credit_product_id' => [
                'required',
                'integer',
                Rule::exists('credit_products', 'id')->where(fn ($q) => $q->where('tenant_id', $activeTenant->id)->where('is_active', true)),
            ],
            'requested_amount' => ['required', 'numeric', 'min:1'],
            'term_months' => ['required', 'integer', 'min:1', 'max:120'],
            'purpose' => ['required', 'string', 'max:255'],
        ]);

        $application = DB::transaction(function () use ($request, $activeTenant, $applicantMode, $loanData) {
            if ($applicantMode === 'new') {
                $applicantData = $request->validate([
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

                $applicant = Applicant::create($applicantData);
                $applicantId = $applicant->id;
            } else {
                $existing = $request->validate([
                    'applicant_id' => [
                        'required',
                        'integer',
                        Rule::exists('applicants', 'id')->where(fn ($q) => $q->where('tenant_id', $activeTenant->id)),
                    ],
                ]);
                $applicantId = (int) $existing['applicant_id'];
            }

            $loanData['applicant_id'] = $applicantId;

            return $this->workflow->createApplication(
                $activeTenant,
                $loanData,
                $request->user(),
                dispatchScoring: ! $request->boolean('evaluate_sync'),
            );
        });

        if ($request->boolean('evaluate_sync')) {
            EvaluateLoanRiskJob::dispatchSync($application->id, $activeTenant->id);
            $message = "Solicitud {$application->reference_code} creada y evaluada inmediatamente.";
        } else {
            $message = "Solicitud {$application->reference_code} creada y encolada para evaluación de riesgo.";
        }

        return redirect()
            ->route('tenant.applications.show', [$activeTenant, $application->id])
            ->with('success', $message);
    }

    public function show(Tenant $tenant, int $application): View
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;

        $model = LoanApplication::query()
            ->with(['applicant', 'creditProduct', 'documents.verifier', 'disbursement.processor', 'payments', 'workflowLogs'])
            ->findOrFail($application);

        return view('applications.show', [
            'tenant' => $activeTenant,
            'allTenants' => Tenant::query()->where('is_active', true)->orderBy('id')->get(),
            'application' => $model,
            'allowedTransitions' => $model->status->allowedTransitions(),
            'amortizationSchedule' => app(LoanCalculator::class)->amortizationSchedule(
                (float) $model->requested_amount,
                (float) $model->interest_rate,
                (int) $model->term_months,
            ),
        ]);
    }

    public function transition(TransitionLoanApplicationRequest $request, Tenant $tenant, int $application): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $model = LoanApplication::query()->findOrFail($application);
        $toStatus = LoanStatus::from($request->validated('to_status'));

        if (
            in_array($toStatus, [LoanStatus::APPROVED, LoanStatus::REJECTED], true)
            && $request->user()
            && ! $request->user()->canApproveOrDisburse()
        ) {
            abort(403, 'Solo supervisores o administradores pueden aprobar o rechazar solicitudes.');
        }

        $this->workflow->transition(
            $model,
            $toStatus,
            $request->user(),
            $request->validated('comment'),
        );

        return redirect()
            ->route('tenant.applications.show', [$activeTenant, $model->id])
            ->with('success', "Estado actualizado a {$toStatus->label()}.");
    }

    public function evaluate(Tenant $tenant, int $application): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $model = LoanApplication::query()->findOrFail($application);

        EvaluateLoanRiskJob::dispatchSync($model->id, $activeTenant->id);

        return redirect()
            ->route('tenant.applications.show', [$activeTenant, $model->id])
            ->with('success', 'Evaluación de scoring ejecutada.');
    }

    public function updateDocument(UpdateDocumentStatusRequest $request, Tenant $tenant, int $application, int $document): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $doc = ApplicationDocument::query()
            ->where('loan_application_id', $application)
            ->findOrFail($document);

        $status = DocumentStatus::from($request->validated('status'));

        $this->workflow->verifyDocument($doc, $status, $request->user(), $request->validated('notes'));

        return redirect()
            ->route('tenant.applications.show', [$activeTenant, $application])
            ->with('success', "Documento actualizado a {$status->label()}.");
    }

    public function disburse(DisburseLoanApplicationRequest $request, Tenant $tenant, int $application): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $model = LoanApplication::query()->findOrFail($application);

        $disbursement = $this->workflow->disburse($model, $request->validated(), $request->user());

        return redirect()
            ->route('tenant.applications.show', [$activeTenant, $model->id])
            ->with('success', "Desembolso ejecutado ({$disbursement->transaction_reference}).");
    }

    public function update(Request $request, Tenant $tenant, int $application): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $model = LoanApplication::query()->with('creditProduct')->findOrFail($application);

        if ($model->status->isTerminal()) {
            return redirect()
                ->route('tenant.applications.show', [$activeTenant, $model->id])
                ->withErrors(['status' => 'No se puede editar una solicitud en estado terminal.']);
        }

        $product = $model->creditProduct;
        $validated = $request->validate([
            'requested_amount' => ['required', 'numeric', 'min:'.($product?->min_amount ?? 1), 'max:'.($product?->max_amount ?? 100000)],
            'term_months' => ['required', 'integer', 'min:'.($product?->min_term_months ?? 1), 'max:'.($product?->max_term_months ?? 120)],
            'purpose' => ['required', 'string', 'max:255'],
        ]);

        $monthlyPayment = app(LoanCalculator::class)->calculateMonthlyPayment(
            (float) $validated['requested_amount'],
            (float) $model->interest_rate,
            (int) $validated['term_months'],
        );

        $model->update([
            ...$validated,
            'estimated_monthly_payment' => $monthlyPayment,
        ]);

        $this->workflow->forgetMetricsCache($activeTenant->id);

        return redirect()
            ->route('tenant.applications.show', [$activeTenant, $model->id])
            ->with('success', "Solicitud {$model->reference_code} actualizada correctamente.");
    }

    public function destroy(Tenant $tenant, int $application): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $model = LoanApplication::query()->findOrFail($application);

        if ($model->status === LoanStatus::DISBURSED) {
            return redirect()
                ->route('tenant.applications.show', [$activeTenant, $model->id])
                ->withErrors(['status' => 'No se puede eliminar una solicitud que ya fue desembolsada.']);
        }

        $ref = $model->reference_code;
        $model->delete();
        $this->workflow->forgetMetricsCache($activeTenant->id);

        return redirect()
            ->route('tenant.dashboard', $activeTenant)
            ->with('success', "Solicitud {$ref} eliminada correctamente.");
    }

    public function recordPayment(Request $request, Tenant $tenant, int $application): RedirectResponse
    {
        $activeTenant = $this->tenantContext->get() ?? $tenant;
        $model = LoanApplication::query()->findOrFail($application);

        $validated = $request->validate([
            'payment_method' => ['nullable', 'string', 'in:transferencia,tarjeta,debito_automatico,efectivo'],
        ]);

        $payment = $this->workflow->recordInstallmentPayment(
            $model,
            $validated['payment_method'] ?? 'transferencia',
            $request->user(),
        );

        return redirect()
            ->route('tenant.applications.show', [$activeTenant, $model->id])
            ->with('success', "Pago de cuota #{$payment->installment_number} registrado ({$payment->reference_code}).");
    }
}
