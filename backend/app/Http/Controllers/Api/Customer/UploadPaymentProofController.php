<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\UploadProofRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class UploadPaymentProofController extends Controller
{
    public function __invoke(UploadProofRequest $request, int $booking): JsonResponse
    {
        $booking = $request->user()->bookings()->findOrFail($booking);

        if ($booking->status !== Booking::STATUS_PENDING_PAYMENT) {
            return response()->json([
                'message' => 'Pemesanan ini tidak sedang menunggu pembayaran.',
            ], 409);
        }

        if ($booking->expires_at && $booking->expires_at->isPast()) {
            return response()->json([
                'message' => 'Batas waktu pembayaran sudah lewat.',
            ], 409);
        }

        $path = $request->file('proof')->store("proofs/{$booking->id}", 'local');

        $payment = DB::transaction(function () use ($booking, $path) {
            // Bukti lama yang belum diperiksa tidak lagi berlaku.
            $booking->payments()
                ->where('status', Payment::STATUS_PENDING)
                ->update([
                    'status' => Payment::STATUS_REJECTED,
                    'reject_reason' => 'Diganti bukti baru oleh pelanggan.',
                ]);

            return $booking->payments()->create([
                'method' => Payment::METHOD_TRANSFER,
                'amount' => $booking->total_price,
                'status' => Payment::STATUS_PENDING,
                'proof_path' => $path,
            ])->refresh();
        });

        return response()->json([
            'payment' => new PaymentResource($payment),
        ], 201);
    }
}