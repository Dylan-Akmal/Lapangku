<?php

namespace Tests\Feature\Owner;

use App\Models\Booking;
use App\Models\SportType;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteVenueTest extends TestCase
{
    use RefreshDatabase;

    private function createCourtFor(Venue $venue)
    {
        $sport = SportType::firstOrCreate(
            ['slug' => 'futsal'],
            ['name' => 'Futsal']
        );

        return $venue->courts()->create([
            'sport_type_id' => $sport->id,
            'name' => 'Lapangan A',
            'base_price_per_hour' => 150000,
        ]);
    }

    public function test_owner_can_delete_own_venue(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);

        $this->asUser($owner)
            ->deleteJson("/api/owner/venues/{$venue->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Tempat berhasil dihapus.');

        $this->assertDatabaseMissing('venues', ['id' => $venue->id]);
    }

    public function test_deleting_venue_also_deletes_its_courts(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = $this->createCourtFor($venue);

        $this->asUser($owner)
            ->deleteJson("/api/owner/venues/{$venue->id}")
            ->assertOk();

        $this->assertDatabaseMissing('courts', ['id' => $court->id]);
    }

    public function test_owner_cannot_delete_venue_of_another_owner(): void
    {
        $owner = User::factory()->owner()->create();
        $venueOfOther = Venue::factory()->create();

        $this->asUser($owner)
            ->deleteJson("/api/owner/venues/{$venueOfOther->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('venues', ['id' => $venueOfOther->id]);
    }

    public function test_venue_with_bookings_cannot_be_deleted(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = $this->createCourtFor($venue);

        Booking::create([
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

        $this->asUser($owner)
            ->deleteJson("/api/owner/venues/{$venue->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('venues', ['id' => $venue->id]);
        $this->assertDatabaseHas('courts', ['id' => $court->id]);
    }

    public function test_customer_cannot_delete_venue(): void
    {
        $customer = User::factory()->create();
        $venue = Venue::factory()->create();

        $this->asUser($customer)
            ->deleteJson("/api/owner/venues/{$venue->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('venues', ['id' => $venue->id]);
    }

    public function test_guest_cannot_delete_venue(): void
    {
        $venue = Venue::factory()->create();

        $this->deleteJson("/api/owner/venues/{$venue->id}")->assertUnauthorized();
    }
}