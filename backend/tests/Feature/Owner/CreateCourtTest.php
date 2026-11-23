<?php

namespace Tests\Feature\Owner;

use App\Models\Court;
use App\Models\SportType;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateCourtTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: Venue, 2: SportType} */
    private function ownerWithVenue(): array
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $sport = SportType::factory()->create(['name' => 'Futsal', 'slug' => 'futsal']);

        return [$owner, $venue, $sport];
    }

    private function validPayload(SportType $sport, array $overrides = []): array
    {
        return array_merge([
            'sport_type_id' => $sport->id,
            'name' => 'Lapangan Futsal A',
            'surface' => 'Rumput sintetis',
            'description' => 'Lapangan futsal indoor.',
            'base_price_per_hour' => 150000,
        ], $overrides);
    }

    public function test_owner_can_create_court(): void
    {
        [$owner, $venue, $sport] = $this->ownerWithVenue();

        $this->asUser($owner)
            ->postJson("/api/owner/venues/{$venue->id}/courts", $this->validPayload($sport))
            ->assertCreated()
            ->assertJsonStructure([
                'court' => [
                    'id', 'venue_id', 'sport_type' => ['id', 'name', 'slug'],
                    'name', 'surface', 'description', 'base_price_per_hour',
                    'is_active', 'created_at',
                ],
            ])
            ->assertJsonPath('court.sport_type.name', 'Futsal')
            ->assertJsonPath('court.base_price_per_hour', 150000);

        $this->assertDatabaseHas('courts', [
            'venue_id' => $venue->id,
            'name' => 'Lapangan Futsal A',
        ]);
    }

    public function test_court_is_active_by_default(): void
    {
        [$owner, $venue, $sport] = $this->ownerWithVenue();

        $this->asUser($owner)
            ->postJson("/api/owner/venues/{$venue->id}/courts", $this->validPayload($sport))
            ->assertCreated()
            ->assertJsonPath('court.is_active', true);
    }

    public function test_name_must_be_unique_within_the_same_venue(): void
    {
        [$owner, $venue, $sport] = $this->ownerWithVenue();
        Court::factory()->create([
            'venue_id' => $venue->id,
            'sport_type_id' => $sport->id,
            'name' => 'Lapangan Futsal A',
        ]);

        $this->asUser($owner)
            ->postJson("/api/owner/venues/{$venue->id}/courts", $this->validPayload($sport))
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Nama lapangan sudah dipakai di tempat ini.');
    }

    public function test_same_name_is_allowed_in_a_different_venue(): void
    {
        [$owner, $venue, $sport] = $this->ownerWithVenue();
        $otherVenue = Venue::factory()->create(['owner_id' => $owner->id]);

        Court::factory()->create([
            'venue_id' => $otherVenue->id,
            'sport_type_id' => $sport->id,
            'name' => 'Lapangan Futsal A',
        ]);

        $this->asUser($owner)
            ->postJson("/api/owner/venues/{$venue->id}/courts", $this->validPayload($sport))
            ->assertCreated();
    }

    public function test_required_fields_are_validated(): void
    {
        [$owner, $venue] = $this->ownerWithVenue();

        $this->asUser($owner)
            ->postJson("/api/owner/venues/{$venue->id}/courts", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sport_type_id', 'name', 'base_price_per_hour']);
    }

    public function test_sport_type_must_exist(): void
    {
        [$owner, $venue, $sport] = $this->ownerWithVenue();

        $this->asUser($owner)
            ->postJson("/api/owner/venues/{$venue->id}/courts", $this->validPayload($sport, [
                'sport_type_id' => 999999,
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.sport_type_id.0', 'Cabang olahraga tidak ditemukan.');
    }

    public function test_price_must_be_at_least_one_thousand(): void
    {
        [$owner, $venue, $sport] = $this->ownerWithVenue();

        $this->asUser($owner)
            ->postJson("/api/owner/venues/{$venue->id}/courts", $this->validPayload($sport, [
                'base_price_per_hour' => 500,
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.base_price_per_hour.0', 'Harga minimal Rp 1.000 per jam.');
    }

    public function test_price_must_not_exceed_ten_million(): void
    {
        [$owner, $venue, $sport] = $this->ownerWithVenue();

        $this->asUser($owner)
            ->postJson("/api/owner/venues/{$venue->id}/courts", $this->validPayload($sport, [
                'base_price_per_hour' => 10000001,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['base_price_per_hour']);
    }

    public function test_price_must_be_a_whole_number(): void
    {
        [$owner, $venue, $sport] = $this->ownerWithVenue();

        $this->asUser($owner)
            ->postJson("/api/owner/venues/{$venue->id}/courts", $this->validPayload($sport, [
                'base_price_per_hour' => 'abc',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['base_price_per_hour']);
    }

    public function test_owner_cannot_create_court_in_another_owners_venue(): void
    {
        [$owner, , $sport] = $this->ownerWithVenue();
        $venueOfOther = Venue::factory()->create();

        $this->asUser($owner)
            ->postJson("/api/owner/venues/{$venueOfOther->id}/courts", $this->validPayload($sport))
            ->assertNotFound();

        $this->assertDatabaseCount('courts', 0);
    }

    public function test_other_owner_gets_not_found_even_with_invalid_data(): void
    {
        [$owner] = $this->ownerWithVenue();
        $venueOfOther = Venue::factory()->create();

        // Kepemilikan dicek sebelum validasi, jadi tidak ada pesan validasi yang bocor.
        $this->asUser($owner)
            ->postJson("/api/owner/venues/{$venueOfOther->id}/courts", [])
            ->assertNotFound();
    }

    public function test_customer_cannot_create_court(): void
    {
        [, $venue, $sport] = $this->ownerWithVenue();
        $customer = User::factory()->create();

        $this->asUser($customer)
            ->postJson("/api/owner/venues/{$venue->id}/courts", $this->validPayload($sport))
            ->assertForbidden();

        $this->assertDatabaseCount('courts', 0);
    }

    public function test_guest_cannot_create_court(): void
    {
        [, $venue, $sport] = $this->ownerWithVenue();

        $this->postJson("/api/owner/venues/{$venue->id}/courts", $this->validPayload($sport))
            ->assertUnauthorized();
    }
}