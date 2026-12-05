<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeleteReviewController extends Controller
{
    public function __invoke(Request $request, int $review): JsonResponse
    {
        $review = Review::where('user_id', $request->user()->id)->findOrFail($review);

        $review->delete();

        return response()->json(['message' => 'Ulasan berhasil dihapus.']);
    }
}