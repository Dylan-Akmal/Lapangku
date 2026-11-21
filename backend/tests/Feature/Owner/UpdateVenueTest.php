<?php

namespace Tests\Feature\Owner;

use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateVenueTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Nama Baru',
            'description' => 'Deskripsi baru.',
            'address' => 'Jl. Baru No. 5',
            'city' => 'Jakarta',
            'latitude' => -6.2,
            'longitude' => 106.8,
            'phone' => '021123456',
            'open_time' => '07:00',
            'close_time' => '23:00',
            'cancellation_hours' => 12,
            'payment_bank_name' => 'Mandiri',
            'payment_account_number' => '9876543210',
            'payment_account_holder' => 'Pemilik Baru',
        ], $overrides);
    }

    public function test_owner_can_update_own_venue_and_slug_stays_the_same(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);

        $this->asUser($owner)
            ->putJson("/api/owner/venues/{$venue->id}", $this->validPayload())
            ->assertOk()
            ->assertJsonPath('venue.name', 'Nama Baru')
            ->assertJsonPath('venue.close_time', '23:00')
            ->assertJsonPath('venue.cancellation_hours', 12)
            ->assertJsonPath('venue.slug', $venue->slug);

        $this->assertDatabaseHas('venues', [
            'id' => $venue->id,
            'name' => 'Nama Baru',
            'city' => 'Jakarta',
            'slug' => $venue->slug,
        ]);
    }

    public function test_owner_cannot_update_venue_of_another_owner(): void
    {
        $owner = User::factory()->owner()->create();
        $venueOfOther = Venue::factory()->create();

        $this->asUser($owner)
            ->putJson("/api/owner/venues/{$venueOfOther->id}", $this->validPayload())
            ->assertNotFound();

        $this->assertDatabaseHas('venues', [
            'id' => $venueOfOther->id,
            'name' => $venueOfOther->name,
        ]);
    }

    public function test_close_time_must_be_after_open_time(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);

        $this->asUser($owner)
            ->putJson("/api/owner/venues/{$venue->id}", $this->validPayload([
                'open_time' => '12:00',
                'close_time' => '09:00',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['close_time']);
    }

    public function test_owner_can_deactivate_venue(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);

        $this->asUser($owner)
            ->putJson("/api/owner/venues/{$venue->id}", $this->validPayload(['is_active' => false]))
            ->assertOk()
            ->assertJsonPath('venue.is_active', false);

        $this->assertDatabaseHas('venues', [
            'id' => $venue->id,
            'is_active' => false,
        ]);
    }

    public function test_customer_cannot_update_venue(): void
    {
        $customer = User::factory()->create();
        $venue = Venue::factory()->create();

        $this->asUser($customer)
            ->putJson("/api/owner/venues/{$venue->id}", $this->validPayload())
            ->assertForbidden();
    }

    public function test_guest_cannot_update_venue(): void
    {
        $venue = Venue::factory()->create();

        $this->putJson("/api/owner/venues/{$venue->id}", $this->validPayload())
            ->assertUnauthorized();
    }
}