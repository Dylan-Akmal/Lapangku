<?php

namespace App\Http\Controllers\Api\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\CatalogVenueDetailResource;
use App\Models\Venue;
use Illuminate\Http\JsonResponse;

class ViewVenueController extends Controller
{
    public function __invoke(int $venue): JsonResponse
    {
        $venue = Venue::query()
            ->where('is_active', true)
            ->withMin(
                ['courts as min_price' => fn ($courts) => $courts->where('is_active', true)],
                'base_price_per_hour'
            )
            ->withAvg('reviews as rating_avg', 'rating')
            ->withCount('reviews')
            ->with([
                'photos',
                'courts' => fn ($courts) => $courts
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->with('sportType'),
            ])
            ->findOrFail($venue);

        return response()->json([
            'venue' => new CatalogVenueDetailResource($venue),
        ]);
    }
}