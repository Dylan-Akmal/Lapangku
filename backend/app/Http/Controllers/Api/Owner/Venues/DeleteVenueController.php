<?php

namespace App\Http\Controllers\Api\Owner\Venues;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeleteVenueController extends Controller
{
    public function __invoke(Request $request, int $venue): JsonResponse
    {
        $venue = $request->user()->venues()->findOrFail($venue);

        $hasBookings = Booking::whereHas(
            'court',
            fn ($query) => $query->where('venue_id', $venue->id)
        )->exists();

        if ($hasBookings) {
            return response()->json([
                'message' => 'Tempat tidak dapat dihapus karena sudah memiliki pemesanan. Nonaktifkan tempat ini sebagai gantinya.',
            ], 409);
        }

        $venue->delete();

        return response()->json(['message' => 'Tempat berhasil dihapus.']);
    }
}