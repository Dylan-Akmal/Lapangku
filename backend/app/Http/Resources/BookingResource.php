<?php

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\PaymentResource;

/** @mixin \App\Models\Booking */
class BookingResource extends JsonResource
{
    private bool $withPaymentInfo = false;

    /** Sertakan rekening tempat (hanya dipakai di halaman detail). */
    public function withPaymentInfo(): static
    {
        $this->withPaymentInfo = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'status' => $this->status,
            'source' => $this->source,
            'booking_date' => $this->booking_date?->format('Y-m-d'),
            'start_time' => substr((string) $this->start_time, 0, 5),
            'end_time' => substr((string) $this->end_time, 0, 5),
            'duration_hours' => $this->duration_hours,
            'total_price' => $this->total_price,
            'customer_name' => $this->customer_name,
            'customer_phone' => $this->customer_phone,
            'notes' => $this->notes,
            'expires_at' => $this->expires_at?->format('Y-m-d H:i'),
            'confirmed_at' => $this->confirmed_at?->format('Y-m-d H:i'),
            'cancelled_at' => $this->cancelled_at?->format('Y-m-d H:i'),
            'cancel_reason' => $this->cancel_reason,
            'court' => $this->whenLoaded('court', fn () => [
                'id' => $this->court->id,
                'name' => $this->court->name,
                'venue' => $this->when(
                    $this->court->relationLoaded('venue') && $this->court->venue,
                    fn () => [
                        'id' => $this->court->venue->id,
                        'name' => $this->court->venue->name,
                        'address' => $this->court->venue->address,
                        'city' => $this->court->venue->city,
                        'phone' => $this->court->venue->phone,
                        'cancellation_hours' => $this->court->venue->cancellation_hours,
                    ]
                ),
            ]),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'payment_info' => $this->when(
                $this->withPaymentInfo
                    && $this->status === Booking::STATUS_PENDING_PAYMENT
                    && $this->relationLoaded('court')
                    && $this->court?->relationLoaded('venue')
                    && $this->court->venue,
                fn () => [
                    'bank_name' => $this->court->venue->payment_bank_name,
                    'account_number' => $this->court->venue->payment_account_number,
                    'account_holder' => $this->court->venue->payment_account_holder,
                    'amount' => $this->total_price,
                    'pay_before' => $this->expires_at?->format('Y-m-d H:i'),
                ]
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}