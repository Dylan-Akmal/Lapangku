<?php

namespace Tests\Feature\Owner;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBookings;
use Tests\TestCase;

class CancelVenueBookingTest extends TestCase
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

    /** @return array{0: User, 1: Court} */
    private function ownerWithCourt(): array
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create([
            'owner_id' => $owner->id,
            'open_time' => '08:00',
            'close_time' => '22:00',
        ]);

        return [$owner, Court::factory()->create(['venue_id' => $venue->id])];
    }

    public function test_owner_can_cancel_a_booking_with_a_reason(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $booking = $this->createBookingAt($court, '2026-12-10 18:00');

        $this->asUser($owner)
            ->postJson("/api/owner/bookings/{$booking->id}/cancel", [
                'reason' => 'Lapangan rusak mendadak',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Pemesanan berhasil dibatalkan.')
            ->assertJsonPath('booking.status', Booking::STATUS_CANCELLED)
            ->assertJsonPath('booking.cancel_reason', 'Lapangan rusak mendadak');

        $this->assertSame(0, BookingSlot::where('booking_id', $booking->id)->count());
    }

    public function test_owner_may_cancel_even_close_to_the_start(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        // Dua jam lagi: pelanggan akan ditolak, pemilik tetap boleh.
        $booking = $this->createBookingAt($court, '2026-12-01 12:00', 1, Booking::STATUS_CONFIRMED);

        $this->asUser($owner)
            ->postJson("/api/owner/bookings/{$booking->id}/cancel", [
                'reason' => 'Lampu lapangan mati total',
            ])
            ->assertOk()
            ->assertJsonPath('booking.status', Booking::STATUS_CANCELLED);
    }

    public function test_reason_is_required_for_owners(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $booking = $this->createBookingAt($court, '2026-12-10 18:00', 1, Booking::STATUS_PENDING_PAYMENT);

        $this->asUser($owner)
            ->postJson("/api/owner/bookings/{$booking->id}/cancel", [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.reason.0', 'Alasan pembatalan wajib diisi.');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::STATUS_PENDING_PAYMENT,
        ]);
    }

    public function test_reason_must_be_long_enough(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $booking = $this->createBookingAt($court, '2026-12-10 18:00');

        $this->asUser($owner)
            ->postJson("/api/owner/bookings/{$booking->id}/cancel", ['reason' => 'ya'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);
    }

    public function test_a_booking_cannot_be_cancelled_twice(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $booking = $this->createBookingAt($court, '2026-12-10 18:00');

        $this->asUser($owner);
        $payload = ['reason' => 'Lapangan rusak mendadak'];

        $this->postJson("/api/owner/bookings/{$booking->id}/cancel", $payload)->assertOk();
        $this->postJson("/api/owner/bookings/{$booking->id}/cancel", $payload)->assertStatus(409);
    }

    public function test_another_owner_cannot_cancel_the_booking(): void
    {
        [, $court] = $this->ownerWithCourt();
        $booking = $this->createBookingAt($court, '2026-12-10 18:00', 1, Booking::STATUS_PENDING_PAYMENT);

        $this->asUser(User::factory()->owner()->create())
            ->postJson("/api/owner/bookings/{$booking->id}/cancel", [
                'reason' => 'Lapangan rusak mendadak',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => Booking::STATUS_PENDING_PAYMENT,
        ]);
    }
    
    public function test_customer_cannot_use_the_owner_route(): void
    {
        [, $court] = $this->ownerWithCourt();
        $booking = $this->createBookingAt($court, '2026-12-10 18:00');

        $this->asUser(User::factory()->create())
            ->postJson("/api/owner/bookings/{$booking->id}/cancel", [
                'reason' => 'Lapangan rusak mendadak',
            ])
            ->assertForbidden();
    }

    public function test_guest_cannot_cancel(): void
    {
        [, $court] = $this->ownerWithCourt();
        $booking = $this->createBookingAt($court, '2026-12-10 18:00');

        $this->postJson("/api/owner/bookings/{$booking->id}/cancel", [
            'reason' => 'Lapangan rusak mendadak',
        ])->assertUnauthorized();
    }
}