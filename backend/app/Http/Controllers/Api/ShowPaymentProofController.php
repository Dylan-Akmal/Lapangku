<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShowPaymentProofController extends Controller
{
    public function __invoke(Request $request, int $payment): StreamedResponse
    {
        $user = $request->user();

        $payment = Payment::with('booking.court.venue')->findOrFail($payment);
        $booking = $payment->booking;

        $isCustomer = $booking?->user_id === $user->id;
        $isOwner = $booking?->court?->venue?->owner_id === $user->id;

        // Bukan pemesan dan bukan pemilik tempat: keberadaannya tidak dibocorkan.
        abort_unless($isCustomer || $isOwner, 404);
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path);
    }
}