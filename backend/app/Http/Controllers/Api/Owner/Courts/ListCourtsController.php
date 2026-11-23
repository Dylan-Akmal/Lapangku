<?php

namespace App\Http\Controllers\Api\Owner\Courts;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourtResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListCourtsController extends Controller
{
    public function __invoke(Request $request, int $venue): AnonymousResourceCollection
    {
        $venue = $request->user()->venues()->findOrFail($venue);

        return CourtResource::collection(
            $venue->courts()->with('sportType')->orderBy('name')->get()
        );
    }
}