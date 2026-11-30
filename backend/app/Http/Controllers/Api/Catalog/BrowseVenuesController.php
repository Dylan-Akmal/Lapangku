<?php

namespace App\Http\Controllers\Api\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\VenueSearchRequest;
use App\Http\Resources\CatalogVenueResource;
use App\Models\Venue;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BrowseVenuesController extends Controller
{
    public function __invoke(VenueSearchRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $query = Venue::query()
            ->where('is_active', true)
            ->whereHas('courts', fn ($courts) => $courts->where('is_active', true))
            ->withMin(
                ['courts as min_price' => fn ($courts) => $courts->where('is_active', true)],
                'base_price_per_hour'
            )
            ->withAvg('reviews as rating_avg', 'rating')
            ->withCount('reviews')
            ->with([
                'courts' => fn ($courts) => $courts->where('is_active', true)->with('sportType'),
            ])
            ->when(
                $filters['search'] ?? null,
                fn ($q, $search) => $q->where('name', 'like', '%'.$search.'%')
            )
            ->when(
                $filters['city'] ?? null,
                fn ($q, $city) => $q->where('city', $city)
            )
            ->when(
                $filters['sport'] ?? null,
                fn ($q, $slug) => $q->whereHas('courts', fn ($courts) => $courts
                    ->where('is_active', true)
                    ->whereHas('sportType', fn ($sport) => $sport->where('slug', $slug)))
            );

        $sort = $filters['sort'] ?? 'newest';

        if ($sort === 'rating') {
            $query->orderByDesc('rating_avg');
        } elseif ($sort === 'price') {
            $query->orderBy('min_price');
        }

        $query->orderByDesc('id');

        return CatalogVenueResource::collection(
            $query->paginate(10)->withQueryString()
        );
    }
}