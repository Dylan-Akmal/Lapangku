<?php

namespace App\Http\Controllers\Api\Owner\Closures;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourtClosureResource;
use App\Models\Court;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListClosuresController extends Controller
{
    public function __invoke(Request $request, int $court): AnonymousResourceCollection
    {
        $court = Court::ownedBy($request->user())->findOrFail($court);

        $closures = $court->closures()
            ->when(
                ! $request->boolean('include_past'),
                fn ($query) => $query->where('end_at', '>=', now())
            )
            ->orderBy('start_at')
            ->get();

        return CourtClosureResource::collection($closures);
    }
}