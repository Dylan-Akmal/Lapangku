<?php

namespace Tests\Concerns;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Review;
use App\Models\User;
use App\Models\Venue;

trait CreatesCatalogData
{
    use CreatesBookings;

    /** Buat tempat aktif beserta satu lapangan aktif. */
    protected function venueWithCourt(array $venue = [], array $court = []): Venue
    {
        $venue = Venue::factory()->create($venue);

        Court::factory()->create(array_merge(['venue_id' => $venue->id], $court));

        return $venue;
    }

    /** Buat satu ulasan (lewat pemesanan yang sudah selesai) dengan nilai tertentu. */
    protected function addReview(Venue $venue, int $rating): Review
    {
        static $hour = 0;
        $hour++;

        $court = $venue->courts()->first()
            ?? Court::factory()->create(['venue_id' => $venue->id]);

        $booking = $this->createBookingAt(
            $court,
            now()->subDays(5)->startOfDay()->addHours($hour)->format('Y-m-d H:i:s'),
            1,
            Booking::STATUS_COMPLETED,
        );

        return Review::create([
            'booking_id' => $booking->id,
            'user_id' => User::factory()->create()->id,
            'venue_id' => $venue->id,
            'rating' => $rating,
        ]);
    }
}