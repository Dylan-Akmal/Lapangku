<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/** @mixin \App\Models\Venue */
class CatalogVenueDetailResource extends CatalogVenueResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'description' => $this->description,
            'phone' => $this->phone,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'cancellation_hours' => $this->cancellation_hours,
            'photos' => $this->whenLoaded('photos', fn () => $this->photos
                ->map(fn ($photo) => ['id' => $photo->id, 'path' => $photo->path])
                ->all()),
            'courts' => CatalogCourtResource::collection($this->whenLoaded('courts')),
        ]);
    }
}