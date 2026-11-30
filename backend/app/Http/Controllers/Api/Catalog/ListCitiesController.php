<?php

namespace App\Http\Controllers\Api\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Venue;
use Illuminate\Http\JsonResponse;

class ListCitiesController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $cities = Venue::query()
            ->where('is_active', true)
            ->whereHas('courts', fn ($courts) => $courts->where('is_active', true))
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        return response()->json(['data' => $cities]);
    }
}