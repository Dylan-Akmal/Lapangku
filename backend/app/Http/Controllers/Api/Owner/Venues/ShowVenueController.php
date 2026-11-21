<?php

namespace App\Http\Controllers\Api\Owner\Venues;

use App\Http\Controllers\Controller;
use App\Http\Resources\VenueResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShowVenueController extends Controller
{
    public function __invoke(Request $request, int $venue): JsonResponse
    {
        $venue = $request->user()->venues()
            ->withCount('courts')
            ->findOrFail($venue);

        return response()->json([
            'venue' => new VenueResource($venue),
        ]);
    }
}