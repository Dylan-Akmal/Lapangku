<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShowBookingReviewController extends Controller
{
    public function __invoke(Request $request, int $booking): JsonResponse
    {
        $booking = $request->user()->bookings()->findOrFail($booking);

        $review = Review::where('booking_id', $booking->id)
            ->with('user')
            ->firstOrFail();

        return response()->json(['review' => new ReviewResource($review)]);
    }
}