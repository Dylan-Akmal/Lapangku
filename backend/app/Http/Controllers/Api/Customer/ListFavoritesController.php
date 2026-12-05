<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\Venue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ListFavoritesController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $ids = Favorite::where('user_id', $request->user()->id)->pluck('venue_id');

        $venues = Venue::query()
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->withMin(
                ['courts as min_price' => fn ($query) => $query->where('is_active', true)],
                'base_price_per_hour'
            )
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $venues->map(fn (Venue $venue) => [
                'id' => $venue->id,
                'name' => $venue->name,
                'city' => $venue->city,
                'address' => $venue->address,
                'open_time' => substr((string) $venue->open_time, 0, 5),
                'close_time' => substr((string) $venue->close_time, 0, 5),
                'min_price' => (int) ($venue->min_price ?? 0),
                'rating_avg' => $venue->reviews_avg_rating === null
                    ? null
                    : round((float) $venue->reviews_avg_rating, 1),
                'reviews_count' => (int) $venue->reviews_count,
            ])->values(),
        ]);
    }
}