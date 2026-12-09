<?php

namespace App\Http\Controllers\Web;

use App\Enums\LoanStatus;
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

class ClientPortalController extends Controller
{
    public function __construct(
        private readonly LoanWorkflowService $workflow,
        private readonly TenantContext $tenantContext,
        private readonly LoanCalculator $calculator,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $doc = trim((string) ($user->document_number ?? ''));
        $email = strtolower(trim((string) $user->email));

        $applicantRecords = Applicant::withoutGlobalScopes()
            ->where(function ($q) use ($doc, $email): void {
                $q->whereRaw('LOWER(email) = ?', [$email]);
                if ($doc !== '') {
                    $q->orWhere('document_number', $doc);
                }
            })
            ->latest('updated_at')
            ->get();

        $applicantProfile = $applicantRecords->first();
        $applicantIds = $applicantRecords->pluck('id');

        $applications = $applicantIds->isNotEmpty()
            ? LoanApplication::withoutGlobalScopes()
                ->with(['tenant', 'applicant', 'creditProduct', 'documents', 'disbursement', 'payments', 'workflowLogs'])
                ->whereIn('applicant_id', $applicantIds)
                ->latest('created_at')
                ->get()
            : collect();

        $selectedRef = strtoupper(trim((string) $request->query('ref', '')));
        $selectedId = (int) $request->query('selected', 0);

        if ($selectedRef !== '') {
            $selectedApp = $applications->firstWhere('reference_code', $selectedRef) ?? $applications->first();
        } elseif ($selectedId > 0) {
            $selectedApp = $applications->firstWhere('id', $selectedId) ?? $applications->first();
        } else {
            $selectedApp = $applications->first();
        }

        $amortizationSchedule = [];
        if ($selectedApp) {
            $baseDate = ($selectedApp->disbursement?->disbursed_at ?? $selectedApp->created_at ?? now())->copy();
            $rawSchedule = $this->calculator->amortizationSchedule(
                (float) $selectedApp->requested_amount,
                (float) $selectedApp->interest_rate,
                (int) $selectedApp->term_months,
            );
            $isDisbursed = $selectedApp->status === LoanStatus::DISBURSED;
            $paidByInstallment = $selectedApp->payments->keyBy('installment_number');

            foreach ($rawSchedule as $row) {
                $dueDate = $baseDate->copy()->addMonths($row['installment']);
                $realPayment = $paidByInstallment->get($row['installment']);
                $amortizationSchedule[] = [
                    ...$row,
                    'due_date' => $realPayment ? $realPayment->paid_at->format('Y-m-d') : $dueDate->format('Y-m-d'),
                    'payment_reference' => $realPayment?->reference_code,
                    'status' => $realPayment
                        ? 'Pagada'
                        : ($isDisbursed ? 'Pendiente' : 'Proyectada'),
                ];
            }
        }

        $activeMonthlyCommitment = (float) $applications
            ->whereIn('status', [LoanStatus::APPROVED, LoanStatus::DISBURSED])
            ->sum('estimated_monthly_payment');

        $stats = [
            'total_applications' => $applications->count(),
            'total_requested' => (float) $applications->sum('requested_amount'),
            'total_disbursed' => (float) $applications
                ->filter(fn ($app) => $app->disbursement !== null)
                ->sum(fn ($app) => (float) $app->disbursement->amount),
            'active_monthly_payment' => $activeMonthlyCommitment,
            'avg_score' => $applications->whereNotNull('risk_score')->avg('risk_score') !== null
                ? (int) round((float) $applications->whereNotNull('risk_score')->avg('risk_score'))
                : null,
        ];

        $tenants = Tenant::query()->where('is_active', true)->orderBy('id')->get();
        $productsByTenant = CreditProduct::withoutGlobalScopes()
            ->whereIn('tenant_id', $tenants->pluck('id'))
            ->where('is_active', true)
            ->orderBy('min_amount')
            ->get()
            ->groupBy('tenant_id');

        return view('client.dashboard', [
            'user' => $user,
            'applicantProfile' => $applicantProfile,
            'applications' => $applications,
            'selectedApp' => $selectedApp,
            'amortizationSchedule' => $amortizationSchedule,
            'stats' => $stats,
            'tenants' => $tenants,
            'productsByTenant' => $productsByTenant,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'document_number' => ['nullable', 'string', 'max:40'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'document_number' => $validated['document_number'] ? trim($validated['document_number']) : null,
        ]);

        return redirect()
            ->route('client.dashboard')
            ->with('success', 'Tu perfil personal y documento vinculado fueron actualizados.');
    }

    public function storeApplication(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'tenant_id' => ['required', 'integer', Rule::exists('tenants', 'id')->where('is_active', true)],
            'credit_product_id' => ['required', 'integer'],
            'document_number' => ['required', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:40'],
            'monthly_income' => ['required', 'numeric', 'min:100'],
            'monthly_expenses' => ['required', 'numeric', 'min:0'],
            'employment_type' => ['required', 'string', Rule::in(['formal', 'dependiente', 'independiente', 'informal'])],
            'credit_history_months' => ['required', 'integer', 'min:0', 'max:600'],
            'requested_amount' => ['required', 'numeric', 'min:50'],
            'term_months' => ['required', 'integer', 'min:1', 'max:120'],
            'purpose' => ['required', 'string', 'max:255'],
        ]);

        $docNumber = trim($validated['document_number']);

        if ($user->document_number !== $docNumber) {
            $user->update(['document_number' => $docNumber]);
        }

        $tenant = Tenant::query()
            ->where('id', $validated['tenant_id'])
            ->where('is_active', true)
            ->firstOrFail();

        $this->tenantContext->set($tenant);

        try {
            $application = DB::transaction(function () use ($tenant, $user, $validated, $docNumber): LoanApplication {
                $applicant = Applicant::query()->updateOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'document_number' => $docNumber,
                    ],
                    [
                        'full_name' => $user->name,
                        'email' => $user->email,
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
                    actor: $user,
                    dispatchScoring: false,
                );
            });

            EvaluateLoanRiskJob::dispatchSync($application->id, $tenant->id);
        } finally {
            $this->tenantContext->clear();
        }

        return redirect()
            ->route('client.dashboard', ['ref' => $application->reference_code])
            ->with('success', "¡Solicitud {$application->reference_code} enviada y evaluada! Ya puedes ver tu cronograma de pagos aquí.");
    }

    public function payInstallment(Request $request, string $referenceCode): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'payment_method' => ['nullable', 'string', 'in:transferencia,tarjeta,debito_automatico'],
        ]);

        $application = LoanApplication::withoutGlobalScopes()
            ->with('applicant')
            ->where('reference_code', strtoupper(trim($referenceCode)))
            ->firstOrFail();

        $ownsApp = $application->applicant && (
            strtolower((string) $application->applicant->email) === strtolower((string) $user->email)
            || ($user->document_number && $application->applicant->document_number === $user->document_number)
        );

        if (! $ownsApp) {
            abort(403, 'No puedes registrar pagos sobre un crédito que no te pertenece.');
        }

        $payment = $this->workflow->recordInstallmentPayment(
            $application,
            $validated['payment_method'] ?? 'transferencia',
            $user,
        );

        return redirect()
            ->route('client.dashboard', ['ref' => $application->reference_code])
            ->with('success', "¡Cuota #{$payment->installment_number} pagada exitosamente! Referencia: {$payment->reference_code}.");
    }
}
