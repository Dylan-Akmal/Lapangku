<?php

namespace Tests\Feature\Owner;

use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowCourtTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_see_own_court(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);

        $this->asUser($owner)
            ->getJson("/api/owner/courts/{$court->id}")
            ->assertOk()
            ->assertJsonPath('court.id', $court->id)
            ->assertJsonPath('court.name', $court->name)
            ->assertJsonPath('court.venue_id', $venue->id)
            ->assertJsonStructure(['court' => ['sport_type' => ['id', 'name', 'slug']]]);
    }

    public function test_owner_cannot_see_court_of_another_owner(): void
    {
        $owner = User::factory()->owner()->create();
        $courtOfOther = Court::factory()->create();

        $this->asUser($owner)
            ->getJson("/api/owner/courts/{$courtOfOther->id}")
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_unknown_court_returns_not_found(): void
    {
        $owner = User::factory()->owner()->create();

        $this->asUser($owner)
            ->getJson('/api/owner/courts/999999')
            ->assertNotFound();
    }

    public function test_non_numeric_court_id_returns_not_found(): void
    {
        $owner = User::factory()->owner()->create();

        $this->asUser($owner)
            ->getJson('/api/owner/courts/abc')
            ->assertNotFound();
    }

    public function test_customer_cannot_see_court(): void
    {
        $customer = User::factory()->create();
        $court = Court::factory()->create();

        $this->asUser($customer)
            ->getJson("/api/owner/courts/{$court->id}")
            ->assertForbidden();
    }

    public function test_guest_cannot_see_court(): void
    {
        $court = Court::factory()->create();

        $this->getJson("/api/owner/courts/{$court->id}")->assertUnauthorized();
    }
}