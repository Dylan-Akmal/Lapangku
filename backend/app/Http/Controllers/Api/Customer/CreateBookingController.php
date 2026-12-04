<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\CreateBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Court;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;

class CreateBookingController extends Controller
{
    public function __invoke(CreateBookingRequest $request, BookingService $bookings): JsonResponse
    {
        $data = $request->validated();

        $court = Court::with('venue')->findOrFail($data['court_id']);

        $booking = $bookings->create($court, $request->user(), $data);

        return response()->json([
            'booking' => (new BookingResource($booking->load('court.venue')))->withPaymentInfo(),
        ], 201);
    }
}