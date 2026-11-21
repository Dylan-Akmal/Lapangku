<?php

namespace App\Http\Controllers\Api\Owner\Venues;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\VenueRequest;
use App\Http\Resources\VenueResource;
use Illuminate\Http\JsonResponse;

class UpdateVenueController extends Controller
{
    public function __invoke(VenueRequest $request, int $venue): JsonResponse
    {
        $venue = $request->user()->venues()->findOrFail($venue);

        $venue->update($request->validated());
        $venue->refresh()->loadCount('courts');

        return response()->json([
            'venue' => new VenueResource($venue),
        ]);
    }
}