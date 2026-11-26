<?php

namespace App\Http\Controllers\Api\Owner\Closures;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\ClosureRequest;
use App\Http\Resources\CourtClosureResource;
use App\Models\Booking;
use App\Models\Court;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CreateClosureController extends Controller
{
    public function __invoke(ClosureRequest $request, int $court): JsonResponse
    {
        $data = $request->validated();

        return DB::transaction(function () use ($request, $court, $data) {
            // Kunci baris lapangan agar tidak berebut dengan pembuatan pemesanan.
            $court = Court::ownedBy($request->user())->lockForUpdate()->findOrFail($court);

            $conflictingCodes = Booking::query()
                ->where('court_id', $court->id)
                ->whereIn('status', [
                    Booking::STATUS_PENDING_PAYMENT,
                    Booking::STATUS_CONFIRMED,
                ])
                ->whereHas('slots', fn ($slots) => $slots
                    ->where('slot_start', '>=', $data['start_at'])
                    ->where('slot_start', '<', $data['end_at']))
                ->orderBy('booking_date')
                ->pluck('code')
                ->all();

            if ($conflictingCodes !== []) {
                return response()->json([
                    'message' => 'Penutupan bentrok dengan pemesanan aktif. Batalkan atau selesaikan pemesanan tersebut terlebih dahulu.',
                    'bookings' => $conflictingCodes,
                ], 409);
            }

            $closure = $court->closures()->create($data)->refresh();

            return response()->json([
                'closure' => new CourtClosureResource($closure),
            ], 201);
        });
    }
}