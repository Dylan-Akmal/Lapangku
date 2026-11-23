<?php

namespace App\Http\Controllers\Api\Owner\Courts;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\CourtRequest;
use App\Http\Resources\CourtResource;
use App\Models\Court;
use Illuminate\Http\JsonResponse;

class UpdateCourtController extends Controller
{
    public function __invoke(CourtRequest $request, int $court): JsonResponse
    {
        $court = Court::ownedBy($request->user())->findOrFail($court);

        $court->update($request->validated());
        $court->refresh()->load('sportType');

        return response()->json([
            'court' => new CourtResource($court),
        ]);
    }
}