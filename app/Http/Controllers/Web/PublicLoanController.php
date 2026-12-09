<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Jobs\EvaluateLoanRiskJob;
use App\Models\Applicant;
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

class PublicLoanController extends Controller
{
    public function __construct(
        private readonly LoanWorkflowService $workflow,
        private readonly TenantContext $tenantContext,
        private readonly LoanCalculator $calculator,
    ) {}

    public function create(): View
    {
        $tenants = Tenant::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $productsByTenant = CreditProduct::withoutGlobalScopes()
            ->whereIn('tenant_id', $tenants->pluck('id'))
            ->where('is_active', true)
            ->orderBy('min_amount')
            ->get()
            ->groupBy('tenant_id');

        return view('public.apply', [
            'tenants' => $tenants,
            'productsByTenant' => $productsByTenant,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'integer', Rule::exists('tenants', 'id')->where('is_active', true)],
            'credit_product_id' => ['required', 'integer'],
            'full_name' => ['required', 'string', 'max:255'],
            'document_number' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'monthly_income' => ['required', 'numeric', 'min:100'],
            'monthly_expenses' => ['required', 'numeric', 'min:0'],
            'employment_type' => ['required', 'string', Rule::in(['formal', 'dependiente', 'independiente', 'informal'])],
            'credit_history_months' => ['required', 'integer', 'min:0', 'max:600'],
            'requested_amount' => ['required', 'numeric', 'min:50'],
            'term_months' => ['required', 'integer', 'min:1', 'max:120'],
            'purpose' => ['required', 'string', 'max:255'],
        ], [
            'tenant_id.required' => 'Selecciona la entidad financiera.',
            'credit_product_id.required' => 'Selecciona un producto de crédito.',
            'full_name.required' => 'Ingresa tu nombre completo.',
            'document_number.required' => 'Ingresa tu número de cédula o documento.',
            'requested_amount.required' => 'Ingresa el monto que deseas solicitar.',
            'purpose.required' => 'Indica el propósito de tu microcrédito.',
        ]);

        $tenant = Tenant::query()
            ->where('id', $validated['tenant_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $this->tenantContext->set($tenant);

        try {
            $application = DB::transaction(function () use ($tenant, $validated): LoanApplication {
                $applicant = Applicant::query()->updateOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'document_number' => trim($validated['document_number']),
                    ],
                    [
                        'full_name' => $validated['full_name'],
                        'email' => $validated['email'],
                        'phone' => $validated['phone'] ?? null,
                        'monthly_income' => $validated['monthly_income'],
                        'monthly_expenses' => $validated['monthly_expenses'],
                        'employment_type' => $validated['employment_type'],
                        'credit_history_months' => $validated['credit_history_months'],
                    ],
                );

                return $this->workflow->createApplication(
                    $tenant,
                    [
                        'applicant_id' => $applicant->id,
                        'credit_product_id' => $validated['credit_product_id'],
                        'requested_amount' => $validated['requested_amount'],
                        'term_months' => $validated['term_months'],
                        'purpose' => $validated['purpose'],
                    ],
                    actor: null,
                    dispatchScoring: false,
                );
            });

            EvaluateLoanRiskJob::dispatchSync($application->id, $tenant->id);
        } finally {
            $this->tenantContext->clear();
        }

        return redirect()
            ->route('public.track', [
                'code' => $application->reference_code,
                'document' => trim($validated['document_number']),
            ])
            ->with('success', "¡Solicitud {$application->reference_code} registrada y evaluada! Guarda este código para consultar tu estado e historial.");
    }

    public function track(Request $request): View
    {
        $mode = $request->query('mode', $request->filled('email') && ! $request->filled('code') ? 'history' : 'code');
        $code = strtoupper(trim((string) $request->query('code', '')));
        $document = trim((string) $request->query('document', ''));
        $email = strtolower(trim((string) $request->query('email', '')));

        $application = null;
        $applicantProfile = null;
        $historyApplications = collect();
        $notFound = false;

        if ($document !== '' && $code !== '') {
            $application = LoanApplication::withoutGlobalScopes()
                ->with(['tenant', 'applicant', 'creditProduct', 'documents', 'disbursement', 'workflowLogs'])
                ->where('reference_code', $code)
                ->whereHas('applicant', fn ($q) => $q->withoutGlobalScopes()->where('document_number', $document))
                ->first();

            if ($application) {
                $applicantProfile = $application->applicant;
                $historyApplications = LoanApplication::withoutGlobalScopes()
                    ->with(['tenant', 'creditProduct', 'disbursement', 'documents', 'workflowLogs'])
                    ->whereHas('applicant', fn ($q) => $q->withoutGlobalScopes()->where('document_number', $document))
                    ->latest('created_at')
                    ->get();
            } else {
                $notFound = true;
            }
        } elseif ($document !== '' && $email !== '') {
            $mode = 'history';
            $applicantIds = Applicant::withoutGlobalScopes()
                ->where('document_number', $document)
                ->whereRaw('LOWER(email) = ?', [$email])
                ->pluck('id');

            if ($applicantIds->isNotEmpty()) {
                $applicantProfile = Applicant::withoutGlobalScopes()
                    ->whereIn('id', $applicantIds)
                    ->latest('updated_at')
                    ->first();

                $historyApplications = LoanApplication::withoutGlobalScopes()
                    ->with(['tenant', 'applicant', 'creditProduct', 'documents', 'disbursement', 'workflowLogs'])
                    ->whereIn('applicant_id', $applicantIds)
                    ->latest('created_at')
                    ->get();

                $selectedRef = strtoupper(trim((string) $request->query('ref', '')));
                $selectedId = (int) $request->query('selected', 0);
                if ($selectedRef !== '') {
                    $application = $historyApplications->firstWhere('reference_code', $selectedRef) ?? $historyApplications->first();
                } elseif ($selectedId > 0) {
                    $application = $historyApplications->firstWhere('id', $selectedId) ?? $historyApplications->first();
                } else {
                    $application = $historyApplications->first();
                }
            } else {
                $notFound = true;
            }
        }

        $amortizationSchedule = $application
            ? $this->calculator->amortizationSchedule(
                (float) $application->requested_amount,
                (float) $application->interest_rate,
                (int) $application->term_months,
            )
            : [];

        $clientStats = [
            'total_applications' => $historyApplications->count(),
            'total_requested' => (float) $historyApplications->sum('requested_amount'),
            'total_disbursed' => (float) $historyApplications
                ->filter(fn ($app) => $app->disbursement !== null)
                ->sum(fn ($app) => (float) $app->disbursement->amount),
            'avg_score' => $historyApplications->whereNotNull('risk_score')->avg('risk_score') !== null
                ? (int) round((float) $historyApplications->whereNotNull('risk_score')->avg('risk_score'))
                : null,
        ];

        return view('public.track', [
            'mode' => $mode,
            'code' => $code,
            'document' => $document,
            'email' => $email,
            'application' => $application,
            'applicantProfile' => $applicantProfile,
            'historyApplications' => $historyApplications,
            'amortizationSchedule' => $amortizationSchedule,
            'clientStats' => $clientStats,
            'notFound' => $notFound,
        ]);
    }
}
