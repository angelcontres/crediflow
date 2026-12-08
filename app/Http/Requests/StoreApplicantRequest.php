<?php

namespace App\Http\Requests;

use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplicantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();

        return [
            'document_number' => [
                'required',
                'string',
                'max:40',
                Rule::unique('applicants', 'document_number')->where(fn ($query) => $query->where('tenant_id', $tenantId)),
            ],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'monthly_income' => ['required', 'numeric', 'min:100'],
            'monthly_expenses' => ['required', 'numeric', 'min:0'],
            'employment_type' => ['required', 'string', Rule::in(['formal', 'dependiente', 'independiente', 'informal'])],
            'credit_history_months' => ['required', 'integer', 'min:0', 'max:600'],
        ];
    }
}
