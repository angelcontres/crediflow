<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreApplicantRequest;
use App\Models\Applicant;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ApplicantController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(): JsonResponse
    {
        $applicants = Applicant::query()
            ->latest('id')
            ->paginate(20);

        return response()->json($applicants);
    }

    public function store(StoreApplicantRequest $request): JsonResponse
    {
        $applicant = Applicant::create($request->validated());

        return response()->json([
            'data' => $applicant,
        ], 201);
    }

    public function show(int $applicant): JsonResponse
    {
        $model = Applicant::query()
            ->withCount('loanApplications')
            ->findOrFail($applicant);

        return response()->json([
            'data' => $model,
        ]);
    }

    public function update(Request $request, int $applicant): JsonResponse
    {
        $model = Applicant::query()->findOrFail($applicant);
        $tenantId = $this->tenantContext->id();

        $validated = $request->validate([
            'document_number' => [
                'sometimes',
                'required',
                'string',
                'max:40',
                Rule::unique('applicants', 'document_number')
                    ->where(fn ($q) => $q->where('tenant_id', $tenantId))
                    ->ignore($model->id),
            ],
            'full_name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'monthly_income' => ['sometimes', 'required', 'numeric', 'min:100'],
            'monthly_expenses' => ['sometimes', 'required', 'numeric', 'min:0'],
            'employment_type' => ['sometimes', 'required', 'string', Rule::in(['formal', 'dependiente', 'independiente', 'informal'])],
            'credit_history_months' => ['sometimes', 'required', 'integer', 'min:0', 'max:600'],
        ]);

        $model->update($validated);

        return response()->json([
            'data' => $model->fresh(),
        ]);
    }

    public function destroy(int $applicant): JsonResponse
    {
        $model = Applicant::query()->findOrFail($applicant);
        $model->delete();

        return response()->json([
            'message' => 'Cliente eliminado correctamente.',
        ]);
    }
}
