<?php

namespace App\Http\Controllers\Api\Owner\Courts;

use App\Http\Controllers\Controller;
use App\Models\Court;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeleteCourtController extends Controller
{
    public function __invoke(Request $request, int $court): JsonResponse
    {
        $court = Court::ownedBy($request->user())->findOrFail($court);

        if ($court->bookings()->exists()) {
            return response()->json([
                'message' => 'Lapangan tidak dapat dihapus karena sudah memiliki pemesanan. Nonaktifkan lapangan ini sebagai gantinya.',
            ], 409);
        }

        $court->delete();

        return response()->json(['message' => 'Lapangan berhasil dihapus.']);
    }
}