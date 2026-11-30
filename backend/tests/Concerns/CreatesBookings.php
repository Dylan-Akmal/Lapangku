<?php

namespace Tests\Concerns;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use Carbon\Carbon;
use Illuminate\Support\Str;

trait CreatesBookings
{
    /**
     * Buat pemesanan beserta satu baris slot per jam, seperti yang dibuat alur pemesanan.
     */
    protected function createBookingAt(
        Court $court,
        string $startsAt,
        int $hours = 1,
        string $status = Booking::STATUS_CONFIRMED,
    ): Booking {
        $start = Carbon::parse($startsAt);

        $booking = Booking::create([
            'code' => 'LPK-'.strtoupper(Str::random(8)),
            'court_id' => $court->id,
            'customer_name' => 'Pelanggan Uji',
            'customer_phone' => '081234567890',
            'booking_date' => $start->toDateString(),
            'start_time' => $start->format('H:i'),
            'end_time' => $start->copy()->addHours($hours)->format('H:i'),
            'duration_hours' => $hours,
            'total_price' => 150000 * $hours,
            'status' => $status,
            'source' => Booking::SOURCE_MANUAL,
        ]);

        for ($i = 0; $i < $hours; $i++) {
            BookingSlot::create([
                'booking_id' => $booking->id,
                'court_id' => $court->id,
                'slot_start' => $start->copy()->addHours($i),
            ]);
        }

        return $booking;
    }
}