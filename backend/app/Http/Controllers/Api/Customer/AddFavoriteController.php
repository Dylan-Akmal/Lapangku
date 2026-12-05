<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\Venue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddFavoriteController extends Controller
{
    public function __invoke(Request $request, int $venue): JsonResponse
    {
        $venue = Venue::where('is_active', true)->findOrFail($venue);

        // Diketuk dua kali tidak membuat baris ganda.
        Favorite::firstOrCreate([
            'user_id' => $request->user()->id,
            'venue_id' => $venue->id,
        ]);

        return response()->json([
            'message' => 'Tempat ditambahkan ke favorit.',
            'favorited' => true,
        ]);
    }
}