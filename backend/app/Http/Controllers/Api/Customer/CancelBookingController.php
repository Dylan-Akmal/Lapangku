<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CancelBookingRequest;
use App\Http\Resources\BookingResource;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;

class CancelBookingController extends Controller
{
    public function __invoke(
        CancelBookingRequest $request,
        BookingService $bookings,
        int $booking,
    ): JsonResponse {
        $booking = $request->user()->bookings()->with('court.venue')->findOrFail($booking);

        $booking = $bookings->cancel(
            $booking,
            $request->validated('reason') ?? 'Dibatalkan oleh pelanggan.',
        );

        return response()->json([
            'message' => 'Pemesanan berhasil dibatalkan.',
            'booking' => new BookingResource($booking->load('court.venue')),
        ]);
    }
}