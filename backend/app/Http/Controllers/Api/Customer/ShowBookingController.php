<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShowBookingController extends Controller
{
    public function __invoke(Request $request, int $booking): JsonResponse
    {
        $booking = $request->user()->bookings()
            ->with([
                'court.venue',
                'payments' => fn ($payments) => $payments->latest('id'),
            ])
            ->findOrFail($booking);

        return response()->json([
            'booking' => (new BookingResource($booking))->withPaymentInfo(),
        ]);
    }
}