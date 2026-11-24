<?php

namespace App\Http\Controllers\Api\Owner\PriceRules;

use App\Http\Controllers\Controller;
use App\Models\CourtPriceRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeletePriceRuleController extends Controller
{
    public function __invoke(Request $request, int $rule): JsonResponse
    {
        $rule = CourtPriceRule::ownedBy($request->user())->findOrFail($rule);

        $rule->delete();

        return response()->json(['message' => 'Aturan harga berhasil dihapus.']);
    }
}