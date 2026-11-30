<?php

namespace App\Http\Controllers\Api\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\AvailabilityRequest;
use App\Models\Court;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class ShowAvailabilityController extends Controller
{
    public function __invoke(
        AvailabilityRequest $request,
        AvailabilityService $availability,
        int $court,
    ): JsonResponse {
        $court = Court::query()
            ->where('is_active', true)
            ->whereHas('venue', fn ($venue) => $venue->where('is_active', true))
            ->with('venue')
            ->findOrFail($court);

        $day = Carbon::createFromFormat('Y-m-d', $request->validated('date'))->startOfDay();

        return response()->json([
            'court' => [
                'id' => $court->id,
                'name' => $court->name,
                'venue_id' => $court->venue_id,
            ],
            'date' => $day->format('Y-m-d'),
            'slots' => $availability->forDay($court, $day),
        ]);
    }
}