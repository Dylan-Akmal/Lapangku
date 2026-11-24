<?php

namespace App\Http\Controllers\Api\Owner\PriceRules;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\PriceRuleRequest;
use App\Http\Resources\CourtPriceRuleResource;
use App\Models\Court;
use Illuminate\Http\JsonResponse;

class CreatePriceRuleController extends Controller
{
    public function __invoke(PriceRuleRequest $request, int $court): JsonResponse
    {
        $court = Court::ownedBy($request->user())->findOrFail($court);

        $rule = $court->priceRules()->create($request->validated())->refresh();

        return response()->json([
            'price_rule' => new CourtPriceRuleResource($rule),
        ], 201);
    }
}