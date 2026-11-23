<?php

namespace Tests\Feature\Owner;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteCourtTest extends TestCase
{
    use RefreshDatabase;

    private function createBookingFor(Court $court): Booking
    {
        return Booking::create([
            'code' => 'LPK-TEST-0001',
            'court_id' => $court->id,
            'customer_name' => 'Pelanggan Uji',
            'customer_phone' => '081234567890',
            'booking_date' => now()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'duration_hours' => 1,
            'total_price' => 150000,
            'status' => Booking::STATUS_CONFIRMED,
            'source' => Booking::SOURCE_MANUAL,
        ]);
    }

    public function test_owner_can_delete_own_court(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);

        $this->asUser($owner)
            ->deleteJson("/api/owner/courts/{$court->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Lapangan berhasil dihapus.');

        $this->assertDatabaseMissing('courts', ['id' => $court->id]);
    }

    public function test_deleting_court_keeps_the_venue(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);

        $this->asUser($owner)
            ->deleteJson("/api/owner/courts/{$court->id}")
            ->assertOk();

        $this->assertDatabaseHas('venues', ['id' => $venue->id]);
    }

    public function test_court_with_bookings_cannot_be_deleted(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);
        $this->createBookingFor($court);

        $this->asUser($owner)
            ->deleteJson("/api/owner/courts/{$court->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('courts', ['id' => $court->id]);
    }

    public function test_owner_cannot_delete_court_of_another_owner(): void
    {
        $owner = User::factory()->owner()->create();
        $courtOfOther = Court::factory()->create();

        $this->asUser($owner)
            ->deleteJson("/api/owner/courts/{$courtOfOther->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('courts', ['id' => $courtOfOther->id]);
    }

    public function test_customer_cannot_delete_court(): void
    {
        $customer = User::factory()->create();
        $court = Court::factory()->create();

        $this->asUser($customer)
            ->deleteJson("/api/owner/courts/{$court->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('courts', ['id' => $court->id]);
    }

    public function test_guest_cannot_delete_court(): void
    {
        $court = Court::factory()->create();

        $this->deleteJson("/api/owner/courts/{$court->id}")->assertUnauthorized();
    }
}