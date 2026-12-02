<?php

namespace Tests\Feature\Console;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBookings;
use Tests\TestCase;

class BookingSchedulerTest extends TestCase
{
    use RefreshDatabase;
    use CreatesBookings;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-01 10:30:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function court(): Court
    {
        $venue = Venue::factory()->create(['open_time' => '08:00', 'close_time' => '22:00']);

        return Court::factory()->create(['venue_id' => $venue->id]);
    }

    public function test_overdue_bookings_are_expired_and_slots_released(): void
    {
        $court = $this->court();
        $booking = $this->createBookingAt($court, '2026-12-10 18:00', 2, Booking::STATUS_PENDING_PAYMENT);
        $booking->update(['expires_at' => now()->subMinutes(5)]);

        $this->artisan('bookings:expire')
            ->expectsOutputToContain('1 pemesanan ditandai kedaluwarsa.')
            ->assertSuccessful();

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::STATUS_EXPIRED,
        ]);
        $this->assertSame(0, BookingSlot::where('booking_id', $booking->id)->count());
    }

    public function test_expired_hour_becomes_available_again(): void
    {
        $court = $this->court();
        $booking = $this->createBookingAt($court, '2026-12-10 18:00');
        $booking->update([
            'status' => Booking::STATUS_PENDING_PAYMENT,
            'expires_at' => now()->subMinute(),
        ]);

        $this->artisan('bookings:expire')->assertSuccessful();

        $response = $this->getJson("/api/courts/{$court->id}/availability?date=2026-12-10")->assertOk();
        $statuses = collect($response->json('slots'))->pluck('status', 'start');

        $this->assertSame('available', $statuses['18:00']);
    }

    public function test_bookings_still_within_the_deadline_are_untouched(): void
    {
        $court = $this->court();
        $booking = $this->createBookingAt($court, '2026-12-10 18:00');
        $booking->update([
            'status' => Booking::STATUS_PENDING_PAYMENT,
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::STATUS_PENDING_PAYMENT,
        ]);
        $this->assertSame(1, BookingSlot::where('booking_id', $booking->id)->count());
    }

    public function test_confirmed_bookings_are_never_expired(): void
    {
        $court = $this->court();
        $booking = $this->createBookingAt($court, '2026-12-10 18:00', 1, Booking::STATUS_CONFIRMED);
        $booking->update(['expires_at' => now()->subHour()]);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::STATUS_CONFIRMED,
        ]);
        $this->assertSame(1, BookingSlot::where('booking_id', $booking->id)->count());
    }

    public function test_running_expire_twice_is_safe(): void
    {
        $court = $this->court();
        $booking = $this->createBookingAt($court, '2026-12-10 18:00');
        $booking->update([
            'status' => Booking::STATUS_PENDING_PAYMENT,
            'expires_at' => now()->subMinute(),
        ]);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->artisan('bookings:expire')
            ->expectsOutputToContain('0 pemesanan ditandai kedaluwarsa.')
            ->assertSuccessful();
    }

    public function test_finished_bookings_are_completed(): void
    {
        $court = $this->court();
        $past = $this->createBookingAt($court, '2026-11-28 18:00', 1, Booking::STATUS_CONFIRMED);

        $this->artisan('bookings:complete')
            ->expectsOutputToContain('1 pemesanan ditandai selesai.')
            ->assertSuccessful();

        $this->assertDatabaseHas('bookings', [
            'id' => $past->id,
            'status' => Booking::STATUS_COMPLETED,
        ]);
    }

    public function test_completed_bookings_keep_their_slots(): void
    {
        $court = $this->court();
        $past = $this->createBookingAt($court, '2026-11-28 18:00', 2, Booking::STATUS_CONFIRMED);

        $this->artisan('bookings:complete')->assertSuccessful();

        // Slot tetap ada sebagai catatan okupansi.
        $this->assertSame(2, BookingSlot::where('booking_id', $past->id)->count());
    }

    public function test_upcoming_bookings_are_not_completed(): void
    {
        $court = $this->court();
        $future = $this->createBookingAt($court, '2026-12-10 18:00', 1, Booking::STATUS_CONFIRMED);

        $this->artisan('bookings:complete')
            ->expectsOutputToContain('0 pemesanan ditandai selesai.')
            ->assertSuccessful();

        $this->assertDatabaseHas('bookings', [
            'id' => $future->id,
            'status' => Booking::STATUS_CONFIRMED,
        ]);
    }

    public function test_pending_and_cancelled_bookings_are_not_completed(): void
    {
        $court = $this->court();
        $pending = $this->createBookingAt($court, '2026-11-28 18:00', 1, Booking::STATUS_PENDING_PAYMENT);
        $cancelled = $this->createBookingAt($court, '2026-11-28 20:00', 1, Booking::STATUS_CANCELLED);

        $this->artisan('bookings:complete')->assertSuccessful();

        $this->assertDatabaseHas('bookings', [
            'id' => $pending->id,
            'status' => Booking::STATUS_PENDING_PAYMENT,
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $cancelled->id,
            'status' => Booking::STATUS_CANCELLED,
        ]);
    }
}