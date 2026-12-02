<?php

namespace App\Http\Controllers\Api\Owner\Bookings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\CancelBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;

class CancelVenueBookingController extends Controller
{
    public function __invoke(
        CancelBookingRequest $request,
        BookingService $bookings,
        int $booking,
    ): JsonResponse {
        $booking = Booking::ownedBy($request->user())
            ->with('court.venue')
            ->findOrFail($booking);

        $booking = $bookings->cancel($booking, $request->validated('reason'), byOwner: true);

        return response()->json([
            'message' => 'Pemesanan berhasil dibatalkan.',
            'booking' => new BookingResource($booking->load('court.venue')),
        ]);
    }
}