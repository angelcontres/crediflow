<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DisbursementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount' => (float) $this->amount,
            'channel' => $this->channel,
            'destination_account' => $this->destination_account,
            'transaction_reference' => $this->transaction_reference,
            'disbursed_at' => $this->disbursed_at?->toIso8601String(),
        ];
    }
}
