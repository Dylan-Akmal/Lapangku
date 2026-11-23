<?php

namespace App\Http\Controllers\Api\Owner\Courts;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourtResource;
use App\Models\Court;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShowCourtController extends Controller
{
    public function __invoke(Request $request, int $court): JsonResponse
    {
        $court = Court::ownedBy($request->user())
            ->with('sportType')
            ->findOrFail($court);

        return response()->json([
            'court' => new CourtResource($court),
        ]);
    }
}