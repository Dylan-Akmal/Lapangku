<?php

namespace App\Http\Controllers\Api\Owner\PriceRules;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourtPriceRuleResource;
use App\Models\Court;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListPriceRulesController extends Controller
{
    public function __invoke(Request $request, int $court): AnonymousResourceCollection
    {
        $court = Court::ownedBy($request->user())->findOrFail($court);

        return CourtPriceRuleResource::collection(
            $court->priceRules()
                ->orderBy('day_type')
                ->orderBy('start_time')
                ->get()
        );
    }
}