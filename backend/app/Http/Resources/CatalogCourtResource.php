<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Court */
class CatalogCourtResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'surface' => $this->surface,
            'description' => $this->description,
            'base_price_per_hour' => $this->base_price_per_hour,
            'sport_type' => new SportTypeResource($this->whenLoaded('sportType')),
        ];
    }
}