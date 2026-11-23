<?php

namespace App\Http\Controllers\Api\Owner\Courts;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\CourtRequest;
use App\Http\Resources\CourtResource;
use Illuminate\Http\JsonResponse;

class CreateCourtController extends Controller
{
    public function __invoke(CourtRequest $request, int $venue): JsonResponse
    {
        $venue = $request->user()->venues()->findOrFail($venue);

        $court = $venue->courts()
            ->create($request->validated())
            ->refresh()
            ->load('sportType');

        return response()->json([
            'court' => new CourtResource($court),
        ], 201);
    }
}