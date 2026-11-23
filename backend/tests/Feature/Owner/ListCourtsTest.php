<?php

namespace Tests\Feature\Owner;

use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListCourtsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_courts_of_own_venue_ordered_by_name(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);

        Court::factory()->create(['venue_id' => $venue->id, 'name' => 'Lapangan B']);
        Court::factory()->create(['venue_id' => $venue->id, 'name' => 'Lapangan A']);

        $this->asUser($owner)
            ->getJson("/api/owner/venues/{$venue->id}/courts")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Lapangan A')
            ->assertJsonPath('data.1.name', 'Lapangan B')
            ->assertJsonStructure([
                'data' => ['*' => [
                    'id', 'venue_id', 'sport_type' => ['id', 'name', 'slug'],
                    'name', 'surface', 'description', 'base_price_per_hour',
                    'is_active', 'created_at',
                ]],
            ]);
    }

    public function test_list_only_contains_courts_of_the_requested_venue(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $otherVenue = Venue::factory()->create(['owner_id' => $owner->id]);

        Court::factory()->count(2)->create(['venue_id' => $venue->id]);
        Court::factory()->create(['venue_id' => $otherVenue->id]);

        $this->asUser($owner)
            ->getJson("/api/owner/venues/{$venue->id}/courts")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_owner_also_sees_inactive_courts(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);

        Court::factory()->inactive()->create(['venue_id' => $venue->id]);

        $this->asUser($owner)
            ->getJson("/api/owner/venues/{$venue->id}/courts")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_active', false);
    }

    public function test_owner_cannot_list_courts_of_another_owners_venue(): void
    {
        $owner = User::factory()->owner()->create();
        $venueOfOther = Venue::factory()->create();

        $this->asUser($owner)
            ->getJson("/api/owner/venues/{$venueOfOther->id}/courts")
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_unknown_venue_returns_not_found(): void
    {
        $owner = User::factory()->owner()->create();

        $this->asUser($owner)
            ->getJson('/api/owner/venues/999999/courts')
            ->assertNotFound();
    }

    public function test_customer_cannot_list_courts(): void
    {
        $customer = User::factory()->create();
        $venue = Venue::factory()->create();

        $this->asUser($customer)
            ->getJson("/api/owner/venues/{$venue->id}/courts")
            ->assertForbidden();
    }

    public function test_guest_cannot_list_courts(): void
    {
        $venue = Venue::factory()->create();

        $this->getJson("/api/owner/venues/{$venue->id}/courts")->assertUnauthorized();
    }
}