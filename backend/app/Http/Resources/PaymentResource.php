<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Payment */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_id' => $this->booking_id,
            'method' => $this->method,
            'amount' => $this->amount,
            'status' => $this->status,
            // Jalur berkas tidak dibuka; bukti hanya dapat dilihat lewat endpoint ini.
            'proof_url' => $this->proof_path
                ? url("/api/payments/{$this->id}/proof")
                : null,
            'reject_reason' => $this->reject_reason,
            'verified_at' => $this->verified_at?->format('Y-m-d H:i'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}