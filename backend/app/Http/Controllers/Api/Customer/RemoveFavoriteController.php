<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\Venue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RemoveFavoriteController extends Controller
{
    public function __invoke(Request $request, int $venue): JsonResponse
    {
        $venue = Venue::where('is_active', true)->findOrFail($venue);

        Favorite::where('user_id', $request->user()->id)
            ->where('venue_id', $venue->id)
            ->delete();

        return response()->json([
            'message' => 'Tempat dihapus dari favorit.',
            'favorited' => false,
        ]);
    }
}