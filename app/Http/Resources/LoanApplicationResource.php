<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenant_id,
            'reference_code' => $this->reference_code,
            'requested_amount' => (float) $this->requested_amount,
            'term_months' => $this->term_months,
            'interest_rate' => (float) $this->interest_rate,
            'estimated_monthly_payment' => (float) $this->estimated_monthly_payment,
            'purpose' => $this->purpose,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'allowed_transitions' => array_map(
                fn ($status) => $status->value,
                $this->status?->allowedTransitions() ?? [],
            ),
            'risk_score' => $this->risk_score,
            'risk_tier' => $this->risk_tier?->value,
            'scoring_breakdown' => $this->scoring_breakdown,
            'status_changed_at' => $this->status_changed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'applicant' => $this->whenLoaded('applicant', fn () => [
                'id' => $this->applicant->id,
                'document_number' => $this->applicant->document_number,
                'full_name' => $this->applicant->full_name,
                'email' => $this->applicant->email,
                'monthly_income' => (float) $this->applicant->monthly_income,
                'monthly_expenses' => (float) $this->applicant->monthly_expenses,
                'employment_type' => $this->applicant->employment_type,
                'credit_history_months' => $this->applicant->credit_history_months,
            ]),
            'credit_product' => $this->whenLoaded('creditProduct', fn () => [
                'id' => $this->creditProduct->id,
                'name' => $this->creditProduct->name,
                'code' => $this->creditProduct->code,
                'annual_interest_rate' => (float) $this->creditProduct->annual_interest_rate,
            ]),
            'documents' => $this->whenLoaded('documents', fn () => $this->documents->map(fn ($doc) => [
                'id' => $doc->id,
                'document_type' => $doc->document_type,
                'label' => $doc->typeLabel(),
                'file_reference' => $doc->file_reference,
                'status' => $doc->status?->value,
                'notes' => $doc->notes,
                'verified_at' => $doc->verified_at?->toIso8601String(),
            ])),
            'disbursement' => new DisbursementResource($this->whenLoaded('disbursement')),
            'workflow_logs' => WorkflowLogResource::collection($this->whenLoaded('workflowLogs')),
        ];
    }
}
