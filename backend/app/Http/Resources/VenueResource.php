<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Venue */
class VenueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'address' => $this->address,
            'city' => $this->city,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'phone' => $this->phone,
            'open_time' => substr((string) $this->open_time, 0, 5),
            'close_time' => substr((string) $this->close_time, 0, 5),
            'cancellation_hours' => $this->cancellation_hours,
            'payment_bank_name' => $this->payment_bank_name,
            'payment_account_number' => $this->payment_account_number,
            'payment_account_holder' => $this->payment_account_holder,
            'cover_path' => $this->cover_path,
            'is_active' => $this->is_active,
            'courts_count' => $this->whenCounted('courts'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}