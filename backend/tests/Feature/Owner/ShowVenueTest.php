<?php

namespace Tests\Feature\Owner;

use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowVenueTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_see_own_venue(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);

        $this->asUser($owner)
            ->getJson("/api/owner/venues/{$venue->id}")
            ->assertOk()
            ->assertJsonPath('venue.id', $venue->id)
            ->assertJsonPath('venue.name', $venue->name)
            ->assertJsonPath('venue.courts_count', 0);
    }

    public function test_owner_cannot_see_venue_of_another_owner(): void
    {
        $owner = User::factory()->owner()->create();
        $venueOfOther = Venue::factory()->create();

        $this->asUser($owner)
            ->getJson("/api/owner/venues/{$venueOfOther->id}")
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_unknown_venue_returns_not_found(): void
    {
        $owner = User::factory()->owner()->create();

        $this->asUser($owner)
            ->getJson('/api/owner/venues/999999')
            ->assertNotFound();
    }

    public function test_non_numeric_venue_id_returns_not_found(): void
    {
        $owner = User::factory()->owner()->create();

        $this->asUser($owner)
            ->getJson('/api/owner/venues/abc')
            ->assertNotFound();
    }

    public function test_customer_cannot_see_owner_venue(): void
    {
        $customer = User::factory()->create();
        $venue = Venue::factory()->create();

        $this->asUser($customer)
            ->getJson("/api/owner/venues/{$venue->id}")
            ->assertForbidden();
    }

    public function test_guest_cannot_see_owner_venue(): void
    {
        $venue = Venue::factory()->create();

        $this->getJson("/api/owner/venues/{$venue->id}")->assertUnauthorized();
    }
}