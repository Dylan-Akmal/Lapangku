<?php

namespace Tests\Feature\Customer;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBookings;
use Tests\TestCase;

class CancelBookingTest extends TestCase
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

    private function court(int $cancellationHours = 24): Court
    {
        $venue = Venue::factory()->create([
            'open_time' => '08:00',
            'close_time' => '22:00',
            'cancellation_hours' => $cancellationHours,
        ]);

        return Court::factory()->create(['venue_id' => $venue->id]);
    }

    /** Pemesanan beserta slotnya yang benar-benar terkunci. */
    private function bookingWithSlot(
        User $customer,
        Court $court,
        string $startsAt = '2026-12-10 18:00',
        string $status = Booking::STATUS_PENDING_PAYMENT,
    ): Booking {
        $booking = $this->createBookingAt($court, $startsAt, 1, $status);
        $booking->update(['user_id' => $customer->id, 'source' => Booking::SOURCE_APP]);

        return $booking->refresh();
    }

    public function test_customer_can_cancel_a_pending_booking(): void
    {
        $customer = User::factory()->create();
        $booking = $this->bookingWithSlot($customer, $this->court());

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/cancel", ['reason' => 'Ada acara mendadak'])
            ->assertOk()
            ->assertJsonPath('message', 'Pemesanan berhasil dibatalkan.')
            ->assertJsonPath('booking.status', Booking::STATUS_CANCELLED)
            ->assertJsonPath('booking.cancel_reason', 'Ada acara mendadak');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::STATUS_CANCELLED,
            'expires_at' => null,
        ]);
        $this->assertNotNull($booking->fresh()->cancelled_at);
    }

    public function test_cancelling_releases_the_slots(): void
    {
        $customer = User::factory()->create();
        $court = $this->court();
        $booking = $this->bookingWithSlot($customer, $court);

        $this->assertSame(1, BookingSlot::where('booking_id', $booking->id)->count());

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/cancel")
            ->assertOk();

        $this->assertSame(0, BookingSlot::where('booking_id', $booking->id)->count());

        $response = $this->getJson("/api/courts/{$court->id}/availability?date=2026-12-10")->assertOk();
        $statuses = collect($response->json('slots'))->pluck('status', 'start');

        $this->assertSame('available', $statuses['18:00']);
    }

    public function test_the_freed_hour_can_be_booked_again(): void
    {
        $customer = User::factory()->create();
        $court = $this->court();
        $booking = $this->bookingWithSlot($customer, $court);

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/cancel")
            ->assertOk();

        $this->asUser(User::factory()->create())
            ->postJson('/api/bookings', [
                'court_id' => $court->id,
                'booking_date' => '2026-12-10',
                'start_time' => '18:00',
                'duration_hours' => 1,
            ])
            ->assertCreated();
    }

    public function test_reason_is_optional_and_gets_a_default(): void
    {
        $customer = User::factory()->create();
        $booking = $this->bookingWithSlot($customer, $this->court());

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/cancel")
            ->assertOk()
            ->assertJsonPath('booking.cancel_reason', 'Dibatalkan oleh pelanggan.');
    }

    public function test_confirmed_booking_can_be_cancelled_well_before_the_deadline(): void
    {
        $customer = User::factory()->create();
        $booking = $this->bookingWithSlot(
            $customer,
            $this->court(24),
            '2026-12-10 18:00',
            Booking::STATUS_CONFIRMED
        );

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/cancel")
            ->assertOk()
            ->assertJsonPath('booking.status', Booking::STATUS_CANCELLED);
    }

    public function test_confirmed_booking_cannot_be_cancelled_too_close_to_the_start(): void
    {
        $customer = User::factory()->create();
        // Sekarang 1 Desember 10:30; main besok 09:00 berarti kurang dari 24 jam lagi.
        $booking = $this->bookingWithSlot(
            $customer,
            $this->court(24),
            '2026-12-02 09:00',
            Booking::STATUS_CONFIRMED
        );

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/cancel")
            ->assertStatus(409)
            ->assertJsonPath(
                'message',
                'Pembatalan hanya dapat dilakukan paling lambat 24 jam sebelum waktu main.'
            );

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::STATUS_CONFIRMED,
        ]);
        $this->assertSame(1, BookingSlot::where('booking_id', $booking->id)->count());
    }

    public function test_pending_booking_can_always_be_cancelled_even_if_close(): void
    {
        $customer = User::factory()->create();
        $booking = $this->bookingWithSlot($customer, $this->court(24), '2026-12-02 09:00');

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/cancel")
            ->assertOk();
    }

    public function test_venue_policy_hours_are_respected(): void
    {
        $customer = User::factory()->create();
        // Kebijakan 2 jam: main besok masih jauh, jadi boleh dibatalkan.
        $booking = $this->bookingWithSlot(
            $customer,
            $this->court(2),
            '2026-12-02 09:00',
            Booking::STATUS_CONFIRMED
        );

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/cancel")
            ->assertOk();
    }

    public function test_a_booking_cannot_be_cancelled_twice(): void
    {
        $customer = User::factory()->create();
        $booking = $this->bookingWithSlot($customer, $this->court());

        $this->asUser($customer);

        $this->postJson("/api/bookings/{$booking->id}/cancel")->assertOk();
        $this->postJson("/api/bookings/{$booking->id}/cancel")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Pemesanan ini sudah tidak dapat dibatalkan.');
    }

    public function test_completed_booking_cannot_be_cancelled(): void
    {
        $customer = User::factory()->create();
        $booking = $this->bookingWithSlot(
            $customer,
            $this->court(),
            '2026-11-20 18:00',
            Booking::STATUS_COMPLETED
        );

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/cancel")
            ->assertStatus(409);
    }

    public function test_customer_cannot_cancel_another_customers_booking(): void
    {
        $booking = $this->bookingWithSlot(User::factory()->create(), $this->court());

        $this->asUser(User::factory()->create())
            ->postJson("/api/bookings/{$booking->id}/cancel")
            ->assertNotFound();

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::STATUS_PENDING_PAYMENT,
        ]);
    }

    public function test_owner_cannot_use_the_customer_cancel_route(): void
    {
        $booking = $this->bookingWithSlot(User::factory()->create(), $this->court());

        $this->asUser(User::factory()->owner()->create())
            ->postJson("/api/bookings/{$booking->id}/cancel")
            ->assertForbidden();
    }

    public function test_guest_cannot_cancel(): void
    {
        $booking = $this->bookingWithSlot(User::factory()->create(), $this->court());

        $this->postJson("/api/bookings/{$booking->id}/cancel")->assertUnauthorized();
    }
}