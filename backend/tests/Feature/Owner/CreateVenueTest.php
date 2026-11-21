<?php

namespace Tests\Feature\Owner;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateVenueTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'GOR Garuda Sport',
            'description' => 'GOR dengan beberapa lapangan.',
            'address' => 'Jl. Soekarno Hatta No. 10',
            'city' => 'Bandung',
            'latitude' => -6.914744,
            'longitude' => 107.60981,
            'phone' => '022123456',
            'open_time' => '08:00',
            'close_time' => '22:00',
            'cancellation_hours' => 24,
            'payment_bank_name' => 'BCA',
            'payment_account_number' => '1234567890',
            'payment_account_holder' => 'Pemilik Uji',
        ], $overrides);
    }

    public function test_owner_can_create_venue(): void
    {
        $owner = User::factory()->owner()->create();

        $this->asUser($owner)
            ->postJson('/api/owner/venues', $this->validPayload())
            ->assertCreated()
            ->assertJsonStructure([
                'venue' => [
                    'id', 'name', 'slug', 'description', 'address', 'city',
                    'latitude', 'longitude', 'phone', 'open_time', 'close_time',
                    'cancellation_hours', 'payment_bank_name', 'payment_account_number',
                    'payment_account_holder', 'cover_path', 'is_active', 'created_at',
                ],
            ])
            ->assertJsonPath('venue.slug', 'gor-garuda-sport')
            ->assertJsonPath('venue.open_time', '08:00')
            ->assertJsonPath('venue.is_active', true);

        $this->assertDatabaseHas('venues', [
            'name' => 'GOR Garuda Sport',
            'owner_id' => $owner->id,
        ]);
    }

    public function test_defaults_are_applied_when_optional_fields_are_missing(): void
    {
        $owner = User::factory()->owner()->create();

        $payload = $this->validPayload();
        unset($payload['cancellation_hours']);

        $this->asUser($owner)
            ->postJson('/api/owner/venues', $payload)
            ->assertCreated()
            ->assertJsonPath('venue.cancellation_hours', 24)
            ->assertJsonPath('venue.is_active', true);
    }

    public function test_slug_is_made_unique_for_duplicate_names(): void
    {
        $owner = User::factory()->owner()->create();

        $this->asUser($owner);

        $this->postJson('/api/owner/venues', $this->validPayload())
            ->assertCreated()
            ->assertJsonPath('venue.slug', 'gor-garuda-sport');

        $this->postJson('/api/owner/venues', $this->validPayload())
            ->assertCreated()
            ->assertJsonPath('venue.slug', 'gor-garuda-sport-2');
    }

    public function test_owner_id_from_request_is_ignored(): void
    {
        $owner = User::factory()->owner()->create();
        $other = User::factory()->owner()->create();

        $this->asUser($owner)
            ->postJson('/api/owner/venues', $this->validPayload(['owner_id' => $other->id]))
            ->assertCreated();

        $this->assertDatabaseHas('venues', [
            'name' => 'GOR Garuda Sport',
            'owner_id' => $owner->id,
        ]);
        $this->assertDatabaseMissing('venues', ['owner_id' => $other->id]);
    }

    public function test_required_fields_are_validated(): void
    {
        $owner = User::factory()->owner()->create();

        $this->asUser($owner)
            ->postJson('/api/owner/venues', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'address', 'city', 'open_time', 'close_time']);
    }

    public function test_close_time_must_be_after_open_time(): void
    {
        $owner = User::factory()->owner()->create();

        $this->asUser($owner)
            ->postJson('/api/owner/venues', $this->validPayload([
                'open_time' => '10:00',
                'close_time' => '08:00',
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.close_time.0', 'Jam tutup harus lebih besar dari jam buka.');
    }

    public function test_time_format_must_be_hours_and_minutes(): void
    {
        $owner = User::factory()->owner()->create();

        $this->asUser($owner)
            ->postJson('/api/owner/venues', $this->validPayload(['open_time' => '8am']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['open_time']);
    }

    public function test_latitude_must_be_within_range(): void
    {
        $owner = User::factory()->owner()->create();

        $this->asUser($owner)
            ->postJson('/api/owner/venues', $this->validPayload(['latitude' => 100]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['latitude']);
    }

    public function test_account_number_must_contain_digits_only(): void
    {
        $owner = User::factory()->owner()->create();

        $this->asUser($owner)
            ->postJson('/api/owner/venues', $this->validPayload(['payment_account_number' => 'ABC123']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['payment_account_number']);
    }

    public function test_customer_cannot_create_venue(): void
    {
        $customer = User::factory()->create();

        $this->asUser($customer)
            ->postJson('/api/owner/venues', $this->validPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('venues', 0);
    }

    public function test_guest_cannot_create_venue(): void
    {
        $this->postJson('/api/owner/venues', $this->validPayload())->assertUnauthorized();
    }
}