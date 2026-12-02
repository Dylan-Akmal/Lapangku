<?php

namespace App\Http\Controllers\Api\Owner\Bookings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\RejectPaymentRequest;
use App\Http\Resources\BookingResource;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;

class RejectPaymentController extends Controller
{
    public function __invoke(RejectPaymentRequest $request, int $payment): JsonResponse
    {
        $owner = $request->user();
        $payment = Payment::ownedBy($owner)->with('booking')->findOrFail($payment);

        if ($payment->status !== Payment::STATUS_PENDING) {
            return response()->json([
                'message' => 'Pembayaran ini sudah diperiksa sebelumnya.',
            ], 409);
        }

        $payment->update([
            'status' => Payment::STATUS_REJECTED,
            'verified_by' => $owner->id,
            'verified_at' => now(),
            'reject_reason' => $request->validated('reason'),
        ]);

        // Pemesanan tetap menunggu pembayaran agar pelanggan dapat mengunggah ulang.
        return response()->json([
            'message' => 'Pembayaran ditolak. Pelanggan dapat mengunggah bukti baru.',
            'booking' => new BookingResource(
                $payment->booking->load(['court.venue', 'payments'])
            ),
        ]);
    }
}