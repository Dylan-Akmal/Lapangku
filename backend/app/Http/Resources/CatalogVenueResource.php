<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Venue */
class CatalogVenueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'city' => $this->city,
            'address' => $this->address,
            'cover_path' => $this->cover_path,
            'open_time' => substr((string) $this->open_time, 0, 5),
            'close_time' => substr((string) $this->close_time, 0, 5),
            'min_price' => $this->min_price !== null ? (int) $this->min_price : null,
            'rating_avg' => $this->rating_avg !== null ? round((float) $this->rating_avg, 1) : null,
            'reviews_count' => (int) ($this->reviews_count ?? 0),
            'sports' => $this->whenLoaded('courts', fn () => $this->sports()),
        ];
    }

    /** Cabang olahraga yang tersedia di tempat ini, diambil dari lapangan yang dimuat. */
    protected function sports(): array
    {
        return $this->courts
            ->pluck('sportType')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values()
            ->map(fn ($sport) => [
                'id' => $sport->id,
                'name' => $sport->name,
                'slug' => $sport->slug,
            ])
            ->all();
    }
}