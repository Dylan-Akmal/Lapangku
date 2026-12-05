<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use Illuminate\Http\JsonResponse;

class UpdateReviewController extends Controller
{
    public function __invoke(ReviewRequest $request, int $review): JsonResponse
    {
        $review = Review::where('user_id', $request->user()->id)->findOrFail($review);

        $review->update([
            'rating' => $request->validated('rating'),
            'comment' => $request->validated('comment'),
        ]);

        return response()->json([
            'message' => 'Ulasan berhasil diperbarui.',
            'review' => new ReviewResource($review->load('user')),
        ]);
    }
}