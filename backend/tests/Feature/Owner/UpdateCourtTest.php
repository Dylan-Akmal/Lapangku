<?php

namespace Tests\Feature\Owner;

use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateCourtTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(Court $court, array $overrides = []): array
    {
        return array_merge([
            'sport_type_id' => $court->sport_type_id,
            'name' => 'Nama Baru',
            'surface' => 'Vinyl',
            'description' => 'Deskripsi baru.',
            'base_price_per_hour' => 200000,
        ], $overrides);
    }

    /** @return array{0: User, 1: Venue, 2: Court} */
    private function ownerWithCourt(): array
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);

        return [$owner, $venue, $court];
    }

    public function test_owner_can_update_own_court(): void
    {
        [$owner, $venue, $court] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->putJson("/api/owner/courts/{$court->id}", $this->validPayload($court))
            ->assertOk()
            ->assertJsonPath('court.name', 'Nama Baru')
            ->assertJsonPath('court.surface', 'Vinyl')
            ->assertJsonPath('court.base_price_per_hour', 200000);

        $this->assertDatabaseHas('courts', [
            'id' => $court->id,
            'venue_id' => $venue->id,
            'name' => 'Nama Baru',
            'base_price_per_hour' => 200000,
        ]);
    }

    public function test_court_can_keep_its_own_name(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->putJson("/api/owner/courts/{$court->id}", $this->validPayload($court, [
                'name' => $court->name,
                'base_price_per_hour' => 250000,
            ]))
            ->assertOk()
            ->assertJsonPath('court.base_price_per_hour', 250000);
    }

    public function test_court_cannot_take_the_name_of_another_court_in_the_venue(): void
    {
        [$owner, $venue, $court] = $this->ownerWithCourt();
        Court::factory()->create(['venue_id' => $venue->id, 'name' => 'Lapangan X']);

        $this->asUser($owner)
            ->putJson("/api/owner/courts/{$court->id}", $this->validPayload($court, [
                'name' => 'Lapangan X',
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Nama lapangan sudah dipakai di tempat ini.');
    }

    public function test_owner_can_deactivate_court(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->putJson("/api/owner/courts/{$court->id}", $this->validPayload($court, [
                'is_active' => false,
            ]))
            ->assertOk()
            ->assertJsonPath('court.is_active', false);

        $this->assertDatabaseHas('courts', [
            'id' => $court->id,
            'is_active' => false,
        ]);
    }

    public function test_court_cannot_be_moved_to_another_venue(): void
    {
        [$owner, $venue, $court] = $this->ownerWithCourt();
        $otherVenue = Venue::factory()->create(['owner_id' => $owner->id]);

        $this->asUser($owner)
            ->putJson("/api/owner/courts/{$court->id}", $this->validPayload($court, [
                'venue_id' => $otherVenue->id,
            ]))
            ->assertOk();

        $this->assertDatabaseHas('courts', [
            'id' => $court->id,
            'venue_id' => $venue->id,
        ]);
    }

    public function test_sport_type_must_exist(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->putJson("/api/owner/courts/{$court->id}", $this->validPayload($court, [
                'sport_type_id' => 999999,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sport_type_id']);
    }

    public function test_owner_cannot_update_court_of_another_owner(): void
    {
        [$owner] = $this->ownerWithCourt();
        $courtOfOther = Court::factory()->create();

        $this->asUser($owner)
            ->putJson("/api/owner/courts/{$courtOfOther->id}", $this->validPayload($courtOfOther))
            ->assertNotFound();

        $this->assertDatabaseHas('courts', [
            'id' => $courtOfOther->id,
            'name' => $courtOfOther->name,
        ]);
    }

    public function test_other_owner_gets_not_found_even_with_invalid_data(): void
    {
        [$owner] = $this->ownerWithCourt();
        $courtOfOther = Court::factory()->create();

        $this->asUser($owner)
            ->putJson("/api/owner/courts/{$courtOfOther->id}", [])
            ->assertNotFound();
    }

    public function test_customer_cannot_update_court(): void
    {
        $customer = User::factory()->create();
        $court = Court::factory()->create();

        $this->asUser($customer)
            ->putJson("/api/owner/courts/{$court->id}", $this->validPayload($court))
            ->assertForbidden();
    }

    public function test_guest_cannot_update_court(): void
    {
        $court = Court::factory()->create();

        $this->putJson("/api/owner/courts/{$court->id}", $this->validPayload($court))
            ->assertUnauthorized();
    }
}