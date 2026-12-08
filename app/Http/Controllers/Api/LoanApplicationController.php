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

    public function transition(TransitionLoanApplicationRequest $request, int $application): LoanApplicationResource
    {
        $model = LoanApplication::query()->findOrFail($application);
        $toStatus = LoanStatus::from($request->validated('to_status'));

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
