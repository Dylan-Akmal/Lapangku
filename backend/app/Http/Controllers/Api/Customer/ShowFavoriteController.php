<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\Venue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShowFavoriteController extends Controller
{
    public function __invoke(Request $request, int $venue): JsonResponse
    {
        $venue = Venue::where('is_active', true)->findOrFail($venue);

        $favorited = Favorite::where('user_id', $request->user()->id)
            ->where('venue_id', $venue->id)
            ->exists();

        return response()->json(['favorited' => $favorited]);
    }
}