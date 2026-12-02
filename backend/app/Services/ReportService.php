<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Payment;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class ReportService
{
    /** Status yang dihitung sebagai pendapatan (BR-13). */
    private const EARNING_STATUSES = [
        Booking::STATUS_CONFIRMED,
        Booking::STATUS_COMPLETED,
    ];

    /** Angka ringkas untuk dashboard pemilik. */
    public function summary(User $owner): array
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        return [
            'bookings_today' => Booking::ownedBy($owner)
                ->where('booking_date', $today)
                ->whereIn('status', self::EARNING_STATUSES)
                ->count(),
            'pending_reviews' => Payment::ownedBy($owner)
                ->where('status', Payment::STATUS_PENDING)
                ->count(),
            'revenue_this_month' => (int) Booking::ownedBy($owner)
                ->whereIn('status', self::EARNING_STATUSES)
                ->whereBetween('booking_date', [$monthStart, $monthEnd])
                ->sum('total_price'),
            'venues_count' => $owner->venues()->count(),
            'courts_count' => Court::ownedBy($owner)->count(),
            'upcoming' => Booking::ownedBy($owner)
                ->with('court.venue')
                ->whereIn('status', self::EARNING_STATUSES)
                ->where('booking_date', '>=', $today)
                ->orderBy('booking_date')
                ->orderBy('start_time')
                ->limit(5)
                ->get(),
        ];
    }

    /** Laporan satu bulan, dengan atau tanpa penyaringan tempat. */
    public function monthly(User $owner, int $year, int $month, ?int $venueId = null): array
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $scoped = fn (Builder $query) => $query
            ->when($venueId, fn ($q, $id) => $q->whereHas(
                'court',
                fn ($court) => $court->where('venue_id', $id)
            ))
            ->whereBetween('booking_date', [$start->toDateString(), $end->toDateString()]);

        $earning = $scoped(Booking::ownedBy($owner))->whereIn('status', self::EARNING_STATUSES);

        $countsByStatus = $scoped(Booking::ownedBy($owner))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return [
            'period' => [
                'year' => $year,
                'month' => $month,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],
            'revenue' => (int) (clone $earning)->sum('total_price'),
            'bookings_count' => (clone $earning)->count(),
            'hours_booked' => (int) (clone $earning)->sum('duration_hours'),
            'bookings_by_status' => $this->allStatuses($countsByStatus),
            'occupancy_rate' => $this->occupancyRate($owner, $start, $end, $venueId),
            'per_court' => $this->perCourt($owner, $start, $end, $venueId),
        ];
    }

    /** Pastikan semua status muncul, termasuk yang nol. */
    private function allStatuses(array $counts): array
    {
        $statuses = [
            Booking::STATUS_PENDING_PAYMENT,
            Booking::STATUS_CONFIRMED,
            Booking::STATUS_COMPLETED,
            Booking::STATUS_CANCELLED,
            Booking::STATUS_EXPIRED,
        ];

        $result = [];

        foreach ($statuses as $status) {
            $result[$status] = (int) ($counts[$status] ?? 0);
        }

        return $result;
    }

    /** Jam terpakai dibagi jam yang tersedia, dalam persen. */
    /** Jam terpakai dibagi jam yang tersedia, dalam persen. */
    private function occupancyRate(User $owner, Carbon $start, Carbon $end, ?int $venueId): float
    {
        $days = $start->daysInMonth;

        $venues = $owner->venues()
            ->when($venueId, fn ($q, $id) => $q->whereKey($id))
            ->withCount('courts')
            ->get();

        $availableHours = 0;

        foreach ($venues as $venue) {
            $open = Carbon::parse($venue->open_time);
            $close = Carbon::parse($venue->close_time);

            // Carbon 3 memberi selisih bertanda, jadi hitung dari buka ke tutup.
            $hoursPerDay = (int) abs($open->diffInHours($close));

            $availableHours += $hoursPerDay * $venue->courts_count * $days;
        }

        if ($availableHours === 0) {
            return 0.0;
        }

        $bookedHours = (int) Booking::ownedBy($owner)
            ->whereIn('status', self::EARNING_STATUSES)
            ->when($venueId, fn ($q, $id) => $q->whereHas(
                'court',
                fn ($court) => $court->where('venue_id', $id)
            ))
            ->whereBetween('booking_date', [$start->toDateString(), $end->toDateString()])
            ->sum('duration_hours');

        return round($bookedHours / $availableHours * 100, 1);
    }

    /** Pendapatan dan jam terpakai untuk tiap lapangan. */
    private function perCourt(User $owner, Carbon $start, Carbon $end, ?int $venueId): array
    {
        return Court::ownedBy($owner)
            ->when($venueId, fn ($q, $id) => $q->where('venue_id', $id))
            ->with('venue:id,name')
            ->get()
            ->map(function (Court $court) use ($start, $end) {
                $bookings = Booking::query()
                    ->where('court_id', $court->id)
                    ->whereIn('status', self::EARNING_STATUSES)
                    ->whereBetween('booking_date', [$start->toDateString(), $end->toDateString()]);

                return [
                    'court_id' => $court->id,
                    'court_name' => $court->name,
                    'venue_name' => $court->venue?->name,
                    'bookings_count' => (clone $bookings)->count(),
                    'hours_booked' => (int) (clone $bookings)->sum('duration_hours'),
                    'revenue' => (int) (clone $bookings)->sum('total_price'),
                ];
            })
            ->sortByDesc('revenue')
            ->values()
            ->all();
    }
}