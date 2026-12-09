<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CreditProduct;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CreditProductController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(Request $request): JsonResponse
    {
        $query = CreditProduct::query()->orderBy('min_amount');

        if (! $request->boolean('include_inactive')) {
            $query->active();
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $this->tenantContext->id();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('credit_products', 'code')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'min_amount' => ['required', 'numeric', 'min:50'],
            'max_amount' => ['required', 'numeric', 'gt:min_amount'],
            'annual_interest_rate' => ['required', 'numeric', 'min:1', 'max:120'],
            'min_term_months' => ['required', 'integer', 'min:1', 'max:120'],
            'max_term_months' => ['required', 'integer', 'gte:min_term_months', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $product = CreditProduct::create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'data' => $product,
        ], 201);
    }

    public function show(int $product): JsonResponse
    {
        $model = CreditProduct::query()->findOrFail($product);

        return response()->json([
            'data' => $model,
        ]);
    }

    public function update(Request $request, int $product): JsonResponse
    {
        $model = CreditProduct::query()->findOrFail($product);
        $tenantId = $this->tenantContext->id();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                Rule::unique('credit_products', 'code')
                    ->where(fn ($q) => $q->where('tenant_id', $tenantId))
                    ->ignore($model->id),
            ],
            'min_amount' => ['sometimes', 'required', 'numeric', 'min:50'],
            'max_amount' => ['sometimes', 'required', 'numeric', 'min:50'],
            'annual_interest_rate' => ['sometimes', 'required', 'numeric', 'min:1', 'max:120'],
            'min_term_months' => ['sometimes', 'required', 'integer', 'min:1', 'max:120'],
            'max_term_months' => ['sometimes', 'required', 'integer', 'min:1', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['code'])) {
            $validated['code'] = strtoupper(trim($validated['code']));
        }

        $model->update($validated);

        return response()->json([
            'data' => $model->fresh(),
        ]);
    }

    public function destroy(int $product): JsonResponse
    {
        $model = CreditProduct::query()->findOrFail($product);

        if ($model->loanApplications()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un producto que tiene solicitudes asociadas. Desactívalo en su lugar.',
            ], 422);
        }

        $model->delete();

        return response()->json([
            'message' => 'Producto de crédito eliminado correctamente.',
        ]);
    }
}
