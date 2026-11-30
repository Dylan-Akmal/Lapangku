<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Booking */
class BookingResource extends JsonResource
{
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
                    ]
                ),
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}