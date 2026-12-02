<?php

namespace App\Http\Controllers\Api\Owner\Bookings;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VerifyPaymentController extends Controller
{
    public function __invoke(Request $request, int $payment): JsonResponse
    {
        $owner = $request->user();
        $payment = Payment::ownedBy($owner)->with('booking')->findOrFail($payment);

        if ($payment->status !== Payment::STATUS_PENDING) {
            return response()->json([
                'message' => 'Pembayaran ini sudah diperiksa sebelumnya.',
            ], 409);
        }

        if ($payment->booking->status !== Booking::STATUS_PENDING_PAYMENT) {
            return response()->json([
                'message' => 'Pemesanan ini tidak sedang menunggu pembayaran.',
            ], 409);
        }

        $booking = DB::transaction(function () use ($payment, $owner) {
            $payment->update([
                'status' => Payment::STATUS_VERIFIED,
                'verified_by' => $owner->id,
                'verified_at' => now(),
                'reject_reason' => null,
            ]);

            $booking = $payment->booking;
            $booking->update([
                'status' => Booking::STATUS_CONFIRMED,
                'confirmed_at' => now(),
                // Dikosongkan agar tugas kedaluwarsa tidak membatalkannya.
                'expires_at' => null,
            ]);

            return $booking->refresh();
        });

        return response()->json([
            'message' => 'Pembayaran diverifikasi dan pemesanan dikonfirmasi.',
            'booking' => new BookingResource($booking->load(['court.venue', 'payments'])),
        ]);
    }
}