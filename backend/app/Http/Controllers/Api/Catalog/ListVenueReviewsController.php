<?php

namespace App\Http\Controllers\Api\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use App\Models\Venue;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListVenueReviewsController extends Controller
{
    public function __invoke(int $venue): AnonymousResourceCollection
    {
        $venue = Venue::where('is_active', true)->findOrFail($venue);

        $reviews = Review::where('venue_id', $venue->id)
            ->with('user')
            ->orderByDesc('created_at')
            ->paginate(10);

        return ReviewResource::collection($reviews);
    }
}