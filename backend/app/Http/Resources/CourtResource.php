<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Court */
class CourtResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'venue_id' => $this->venue_id,
            'sport_type' => new SportTypeResource($this->whenLoaded('sportType')),
            'name' => $this->name,
            'surface' => $this->surface,
            'description' => $this->description,
            'base_price_per_hour' => $this->base_price_per_hour,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}