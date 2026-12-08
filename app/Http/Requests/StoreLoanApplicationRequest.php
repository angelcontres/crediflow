<?php

namespace App\Http\Requests;

use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLoanApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();

        return [
            'applicant_id' => [
                'required',
                'integer',
                Rule::exists('applicants', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'credit_product_id' => [
                'required',
                'integer',
                Rule::exists('credit_products', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId)->where('is_active', true)),
            ],
            'requested_amount' => ['required', 'numeric', 'min:1'],
            'term_months' => ['required', 'integer', 'min:1', 'max:120'],
            'purpose' => ['required', 'string', 'max:255'],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'evaluate_sync' => ['nullable', 'boolean'],
        ];
    }
}
