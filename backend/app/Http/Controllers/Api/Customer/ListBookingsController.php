<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\BookingListRequest;
use App\Http\Resources\BookingResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListBookingsController extends Controller
{
    public function __invoke(BookingListRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $bookings = $request->user()->bookings()
            ->with('court.venue')
            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) => $query->where('status', $status)
            )
            ->when(
                $request->boolean('upcoming'),
                fn ($query) => $query->where('booking_date', '>=', now()->toDateString())
            )
            ->orderByDesc('booking_date')
            ->orderByDesc('start_time')
            ->paginate(10)
            ->withQueryString();

        return BookingResource::collection($bookings);
    }
}