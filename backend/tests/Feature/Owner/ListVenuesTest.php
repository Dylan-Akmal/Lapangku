<?php

namespace Tests\Feature\Owner;

use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListVenuesTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_only_own_venues(): void
    {
        $owner = User::factory()->owner()->create();
        $otherOwner = User::factory()->owner()->create();

        $own = Venue::factory()->count(2)->create(['owner_id' => $owner->id]);
        Venue::factory()->create(['owner_id' => $otherOwner->id]);

        $response = $this->asUser($owner)->getJson('/api/owner/venues');

        $response->assertOk()->assertJsonCount(2, 'data');

        $returnedIds = collect($response->json('data'))->pluck('id')->sort()->values()->all();
        $expectedIds = $own->pluck('id')->sort()->values()->all();

        $this->assertSame($expectedIds, $returnedIds);
    }

    public function test_owner_can_search_venues_by_name(): void
    {
        $owner = User::factory()->owner()->create();

        Venue::factory()->create(['owner_id' => $owner->id, 'name' => 'GOR Alpha', 'slug' => 'gor-alpha']);
        Venue::factory()->create(['owner_id' => $owner->id, 'name' => 'GOR Beta', 'slug' => 'gor-beta']);

        $this->asUser($owner)
            ->getJson('/api/owner/venues?search=Alpha')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'GOR Alpha');
    }

    public function test_list_is_paginated_by_ten(): void
    {
        $owner = User::factory()->owner()->create();
        Venue::factory()->count(12)->create(['owner_id' => $owner->id]);

        $this->asUser($owner);

        $this->getJson('/api/owner/venues')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson('/api/owner/venues?page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_customer_cannot_list_owner_venues(): void
    {
        $customer = User::factory()->create();

        $this->asUser($customer)
            ->getJson('/api/owner/venues')
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak memiliki akses ke fitur ini.');
    }

    public function test_guest_cannot_list_owner_venues(): void
    {
        $this->getJson('/api/owner/venues')->assertUnauthorized();
    }
}