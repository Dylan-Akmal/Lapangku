<?php

namespace App\Services;

use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\CourtClosure;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class AvailabilityService
{
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_BOOKED = 'booked';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_PAST = 'past';

    public function __construct(private readonly PriceCalculator $prices)
    {
    }

    /**
     * Status dan harga setiap jam sewa pada satu hari, dari jam buka sampai jam tutup tempat.
     *
     * @return array<int, array{start: string, end: string, status: string, price: int}>
     */
    public function forDay(Court $court, CarbonInterface $day, ?CarbonInterface $now = null): array
    {
        $now ??= now();
        $venue = $court->venue;
        $date = $day->format('Y-m-d');

        $slotStarts = $this->slotStarts(
            Carbon::parse($date.' '.$venue->open_time),
            Carbon::parse($date.' '.$venue->close_time),
        );

        if ($slotStarts === []) {
            return [];
        }

        $rangeStart = $slotStarts[0];
        $rangeEnd = end($slotStarts)->copy()->addHour();

        $prices = $this->prices->slotPrices($court, $rangeStart, count($slotStarts));
        $booked = $this->bookedStarts($court, $rangeStart, $rangeEnd);
        $closures = CourtClosure::query()
            ->where('court_id', $court->id)
            ->where('start_at', '<', $rangeEnd)
            ->where('end_at', '>', $rangeStart)
            ->get();

        $slots = [];

        foreach ($slotStarts as $index => $start) {
            $end = $start->copy()->addHour();

            $slots[] = [
                'start' => $start->format('H:i'),
                'end' => $end->format('H:i'),
                'status' => $this->statusOf($start, $end, $now, $booked, $closures),
                'price' => $prices[$index]['price'],
            ];
        }

        return $slots;
    }

    /**
     * Awal setiap jam penuh yang muat di dalam jam buka sampai jam tutup.
     * Jam buka 08:30 mulai dari 09:00, jam tutup 22:30 berakhir di 22:00.
     *
     * @return array<int, Carbon>
     */
    private function slotStarts(Carbon $open, Carbon $close): array
    {
        $cursor = $open->copy()->startOfHour();

        if ($open->gt($cursor)) {
            $cursor->addHour();
        }

        $limit = $close->copy()->startOfHour();
        $starts = [];

        while ($cursor->lt($limit)) {
            $starts[] = $cursor->copy();
            $cursor->addHour();
        }

        return $starts;
    }

    /** @return array<string, true> */
    private function bookedStarts(Court $court, Carbon $from, Carbon $to): array
    {
        return BookingSlot::query()
            ->where('court_id', $court->id)
            ->where('slot_start', '>=', $from)
            ->where('slot_start', '<', $to)
            ->get(['slot_start'])
            ->mapWithKeys(fn (BookingSlot $slot) => [
                $slot->slot_start->format('Y-m-d H:i:s') => true,
            ])
            ->all();
    }

    /**
     * @param  array<string, true>  $booked
     * @param  Collection<int, CourtClosure>  $closures
     */
    private function statusOf(
        Carbon $start,
        Carbon $end,
        CarbonInterface $now,
        array $booked,
        Collection $closures,
    ): string {
        if ($start->lte($now)) {
            return self::STATUS_PAST;
        }

        foreach ($closures as $closure) {
            if ($closure->start_at->lt($end) && $closure->end_at->gt($start)) {
                return self::STATUS_CLOSED;
            }
        }

        if (isset($booked[$start->format('Y-m-d H:i:s')])) {
            return self::STATUS_BOOKED;
        }

        return self::STATUS_AVAILABLE;
    }
}