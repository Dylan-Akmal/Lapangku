<?php

namespace App\Http\Controllers\Api\Owner\Venues;

use App\Http\Controllers\Controller;
use App\Http\Resources\VenueResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListVenuesController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $venues = $request->user()->venues()
            ->withCount('courts')
            ->when(
                $request->query('search'),
                fn ($query, $search) => $query->where('name', 'like', '%'.$search.'%')
            )
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return VenueResource::collection($venues);
    }
}