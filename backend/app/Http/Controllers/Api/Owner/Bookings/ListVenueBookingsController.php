<?php

namespace App\Http\Controllers\Api\Owner\Bookings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\BookingListRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListVenueBookingsController extends Controller
{
    public function __invoke(BookingListRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $bookings = Booking::ownedBy($request->user())
            ->with([
                'court.venue',
                'payments' => fn ($payments) => $payments->latest('id'),
            ])
            ->when(
                $filters['venue_id'] ?? null,
                fn ($query, $venueId) => $query->whereHas(
                    'court',
                    fn ($court) => $court->where('venue_id', $venueId)
                )
            )
            ->when(
                $filters['court_id'] ?? null,
                fn ($query, $courtId) => $query->where('court_id', $courtId)
            )
            ->when(
                $filters['date'] ?? null,
                fn ($query, $date) => $query->where('booking_date', $date)
            )
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) => $query->where('status', $status)
            )
            ->when(
                $request->boolean('needs_review'),
                fn ($query) => $query
                    ->where('status', Booking::STATUS_PENDING_PAYMENT)
                    ->whereHas('payments', fn ($payments) => $payments
                        ->where('status', Payment::STATUS_PENDING))
            )
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->paginate(15)
            ->withQueryString();

        return BookingResource::collection($bookings);
    }
}