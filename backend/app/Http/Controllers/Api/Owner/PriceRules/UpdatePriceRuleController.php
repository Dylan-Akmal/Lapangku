<?php

namespace App\Http\Controllers\Api\Owner\PriceRules;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\PriceRuleRequest;
use App\Http\Resources\CourtPriceRuleResource;
use App\Models\CourtPriceRule;
use Illuminate\Http\JsonResponse;

class UpdatePriceRuleController extends Controller
{
    public function __invoke(PriceRuleRequest $request, int $rule): JsonResponse
    {
        $rule = CourtPriceRule::ownedBy($request->user())->findOrFail($rule);

        $rule->update($request->validated());

        return response()->json([
            'price_rule' => new CourtPriceRuleResource($rule->refresh()),
        ]);
    }
}