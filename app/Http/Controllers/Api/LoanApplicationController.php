<?php

namespace App\Http\Controllers\Api;

use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\DisburseLoanApplicationRequest;
use App\Http\Requests\StoreLoanApplicationRequest;
use App\Http\Requests\TransitionLoanApplicationRequest;
use App\Http\Resources\DisbursementResource;
use App\Http\Resources\LoanApplicationResource;
use App\Jobs\EvaluateLoanRiskJob;
use App\Models\LoanApplication;
use App\Services\LoanCalculator;
use App\Services\LoanWorkflowService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LoanApplicationController extends Controller
{
    public function __construct(
        private readonly LoanWorkflowService $workflow,
        private readonly TenantContext $tenantContext,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = LoanApplication::query()
            ->with(['applicant', 'creditProduct', 'disbursement'])
            ->latest('created_at');

        if ($status = $request->query('status')) {
            $query->status($status);
        }

        return LoanApplicationResource::collection($query->paginate(15));
    }

    public function store(StoreLoanApplicationRequest $request): JsonResponse
    {
        $tenant = $this->tenantContext->get();
        $validated = $request->validated();

        $application = $this->workflow->createApplication(
            $tenant,
            $validated,
            $request->user(),
            dispatchScoring: ! $request->boolean('evaluate_sync'),
        );

        if ($request->boolean('evaluate_sync')) {
            EvaluateLoanRiskJob::dispatchSync($application->id, $tenant->id);
            $application = LoanApplication::query()
                ->with(['applicant', 'creditProduct', 'documents', 'disbursement', 'workflowLogs'])
                ->findOrFail($application->id);
        }

        return (new LoanApplicationResource($application))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $application): LoanApplicationResource
    {
        $model = LoanApplication::query()
            ->with(['applicant', 'creditProduct', 'documents', 'disbursement', 'workflowLogs'])
            ->findOrFail($application);

        return new LoanApplicationResource($model);
    }

    public function update(Request $request, int $application): LoanApplicationResource|JsonResponse
    {
        $model = LoanApplication::query()->with('creditProduct')->findOrFail($application);

        if ($model->status->isTerminal()) {
            return response()->json([
                'message' => 'No se puede editar una solicitud en estado terminal.',
            ], 422);
        }

        $product = $model->creditProduct;
        $validated = $request->validate([
            'requested_amount' => ['sometimes', 'required', 'numeric', 'min:'.($product?->min_amount ?? 1), 'max:'.($product?->max_amount ?? 100000)],
            'term_months' => ['sometimes', 'required', 'integer', 'min:'.($product?->min_term_months ?? 1), 'max:'.($product?->max_term_months ?? 120)],
            'purpose' => ['sometimes', 'required', 'string', 'max:255'],
        ]);

        $amount = (float) ($validated['requested_amount'] ?? $model->requested_amount);
        $termMonths = (int) ($validated['term_months'] ?? $model->term_months);
        $monthlyPayment = app(LoanCalculator::class)->calculateMonthlyPayment(
            $amount,
            (float) $model->interest_rate,
            $termMonths,
        );

        $model->update([
            ...$validated,
            'estimated_monthly_payment' => $monthlyPayment,
        ]);

        $this->workflow->forgetMetricsCache($model->tenant_id);

        return new LoanApplicationResource($model->fresh(['applicant', 'creditProduct', 'documents', 'disbursement', 'workflowLogs']));
    }

    public function destroy(int $application): JsonResponse
    {
        $model = LoanApplication::query()->findOrFail($application);

        if ($model->status === LoanStatus::DISBURSED) {
            return response()->json([
                'message' => 'No se puede eliminar una solicitud que ya fue desembolsada.',
            ], 422);
        }

        $tenantId = $model->tenant_id;
        $model->delete();
        $this->workflow->forgetMetricsCache($tenantId);

        return response()->json([
            'message' => 'Solicitud eliminada correctamente.',
        ]);
    }

    public function transition(TransitionLoanApplicationRequest $request, int $application): LoanApplicationResource|JsonResponse
    {
        $model = LoanApplication::query()->findOrFail($application);
        $toStatus = LoanStatus::from($request->validated('to_status'));

        if (
            in_array($toStatus, [LoanStatus::APPROVED, LoanStatus::REJECTED], true)
            && $request->user()
            && ! $request->user()->canApproveOrDisburse()
        ) {
            return response()->json([
                'message' => 'Acceso denegado (RBAC): solo supervisores o administradores pueden aprobar o rechazar solicitudes.',
            ], 403);
        }

        $updated = $this->workflow->transition(
            $model,
            $toStatus,
            $request->user(),
            $request->validated('comment'),
        );

        return new LoanApplicationResource($updated);
    }

    public function evaluate(int $application): LoanApplicationResource
    {
        $model = LoanApplication::query()->findOrFail($application);
        $tenant = $this->tenantContext->get();

        EvaluateLoanRiskJob::dispatchSync($model->id, $tenant->id);

        $refreshed = LoanApplication::query()
            ->with(['applicant', 'creditProduct', 'documents', 'disbursement', 'workflowLogs'])
            ->findOrFail($model->id);

        return new LoanApplicationResource($refreshed);
    }

    public function disburse(DisburseLoanApplicationRequest $request, int $application): JsonResponse
    {
        $model = LoanApplication::query()->findOrFail($application);
        $disbursement = $this->workflow->disburse($model, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Desembolso ejecutado correctamente.',
            'data' => new DisbursementResource($disbursement),
        ], 201);
    }

    public function payments(int $application): JsonResponse
    {
        $model = LoanApplication::query()->with('payments')->findOrFail($application);

        return response()->json([
            'data' => $model->payments,
            'paid_installments' => $model->payments->count(),
            'total_installments' => $model->term_months,
            'total_paid' => round((float) $model->payments->sum('amount'), 2),
        ]);
    }

    public function recordPayment(Request $request, int $application): JsonResponse
    {
        $model = LoanApplication::query()->findOrFail($application);
        $validated = $request->validate([
            'payment_method' => ['nullable', 'string', 'in:transferencia,tarjeta,debito_automatico,efectivo'],
        ]);

        $payment = $this->workflow->recordInstallmentPayment(
            $model,
            $validated['payment_method'] ?? 'transferencia',
            $request->user(),
        );

        return response()->json([
            'message' => 'Pago de cuota registrado correctamente.',
            'data' => $payment,
        ], 201);
    }

    public function metrics(): JsonResponse
    {
        $tenant = $this->tenantContext->get();

        return response()->json([
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
            ],
            'data' => $this->workflow->getTenantMetrics($tenant),
        ]);
    }
}
