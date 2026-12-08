<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DisburseLoanApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'channel' => ['required', 'string', Rule::in(['transferencia_inmediata', 'ach', 'billetera_digital'])],
            'destination_account' => ['required', 'string', 'min:4', 'max:80'],
        ];
    }
}
