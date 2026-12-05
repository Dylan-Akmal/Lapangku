<?php

namespace App\Http\Controllers\Api\Customer;

use App\Exceptions\BookingConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Booking;
use App\Models\Review;
use Illuminate\Http\JsonResponse;

class CreateReviewController extends Controller
{
    public function __invoke(ReviewRequest $request, int $booking): JsonResponse
    {
        $booking = $request->user()
            ->bookings()
            ->with('court.venue')
            ->findOrFail($booking);

        // Hanya pemesanan yang benar-benar dipakai yang boleh diulas.
        if ($booking->status !== Booking::STATUS_COMPLETED) {
            throw new BookingConflictException(
                'Ulasan hanya dapat ditulis setelah pemesanan selesai.'
            );
        }

        if (Review::where('booking_id', $booking->id)->exists()) {
            throw new BookingConflictException('Pemesanan ini sudah pernah diulas.');
        }

        $review = Review::create([
            'booking_id' => $booking->id,
            'user_id' => $request->user()->id,
            // Tempat diambil dari pemesanan, bukan dari kiriman pengguna.
            'venue_id' => $booking->court->venue_id,
            'rating' => $request->validated('rating'),
            'comment' => $request->validated('comment'),
        ]);

        return response()->json([
            'message' => 'Terima kasih, ulasan Anda sudah tersimpan.',
            'review' => new ReviewResource($review->load('user')),
        ], 201);
    }
}