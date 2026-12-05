<?php

namespace Tests\Feature\Customer;

use App\Models\Court;
use App\Models\Favorite;
use App\Models\Review;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    private function venue(array $attributes = []): Venue
    {
        $venue = Venue::factory()->create($attributes);
        Court::factory()->create(['venue_id' => $venue->id, 'base_price_per_hour' => 90000]);

        return $venue;
    }

    public function test_customer_can_add_a_venue_to_favorites(): void
    {
        $customer = User::factory()->create();
        $venue = $this->venue();

        $this->asUser($customer)
            ->postJson("/api/venues/{$venue->id}/favorite")
            ->assertOk()
            ->assertJsonPath('message', 'Tempat ditambahkan ke favorit.')
            ->assertJsonPath('favorited', true);

        $this->assertDatabaseHas('favorites', [
            'user_id' => $customer->id,
            'venue_id' => $venue->id,
        ]);
    }

    public function test_adding_twice_does_not_create_a_duplicate(): void
    {
        $customer = User::factory()->create();
        $venue = $this->venue();

        $this->asUser($customer);

        $this->postJson("/api/venues/{$venue->id}/favorite")->assertOk();
        $this->postJson("/api/venues/{$venue->id}/favorite")->assertOk();

        $this->assertDatabaseCount('favorites', 1);
    }

    public function test_customer_can_remove_a_favorite(): void
    {
        $customer = User::factory()->create();
        $venue = $this->venue();

        Favorite::create(['user_id' => $customer->id, 'venue_id' => $venue->id]);

        $this->asUser($customer)
            ->deleteJson("/api/venues/{$venue->id}/favorite")
            ->assertOk()
            ->assertJsonPath('favorited', false);

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_removing_a_venue_that_is_not_a_favorite_still_succeeds(): void
    {
        $customer = User::factory()->create();
        $venue = $this->venue();

        $this->asUser($customer)
            ->deleteJson("/api/venues/{$venue->id}/favorite")
            ->assertOk()
            ->assertJsonPath('favorited', false);
    }

    public function test_status_reflects_whether_the_venue_is_a_favorite(): void
    {
        $customer = User::factory()->create();
        $venue = $this->venue();

        $this->asUser($customer);

        $this->getJson("/api/venues/{$venue->id}/favorite")
            ->assertOk()
            ->assertJsonPath('favorited', false);

        $this->postJson("/api/venues/{$venue->id}/favorite")->assertOk();

        $this->getJson("/api/venues/{$venue->id}/favorite")
            ->assertOk()
            ->assertJsonPath('favorited', true);
    }

    public function test_favorites_of_other_customers_are_not_visible(): void
    {
        $customer = User::factory()->create();
        $venue = $this->venue();

        Favorite::create(['user_id' => User::factory()->create()->id, 'venue_id' => $venue->id]);

        $this->asUser($customer);

        $this->getJson("/api/venues/{$venue->id}/favorite")
            ->assertOk()
            ->assertJsonPath('favorited', false);

        $this->getJson('/api/favorites')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_list_returns_favorited_venues_sorted_by_name(): void
    {
        $customer = User::factory()->create();
        $zebra = $this->venue(['name' => 'Zebra Sport Hall']);
        $arena = $this->venue(['name' => 'Arena Champion']);

        foreach ([$zebra, $arena] as $venue) {
            Favorite::create(['user_id' => $customer->id, 'venue_id' => $venue->id]);
        }

        $this->asUser($customer)
            ->getJson('/api/favorites')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Arena Champion')
            ->assertJsonPath('data.1.name', 'Zebra Sport Hall')
            ->assertJsonStructure([
                'data' => ['*' => [
                    'id', 'name', 'city', 'address',
                    'open_time', 'close_time', 'min_price',
                    'rating_avg', 'reviews_count',
                ]],
            ]);
    }

    public function test_list_includes_price_and_rating(): void
    {
        $customer = User::factory()->create();
        $venue = $this->venue();

        Favorite::create(['user_id' => $customer->id, 'venue_id' => $venue->id]);
        Review::factory()->create(['venue_id' => $venue->id, 'rating' => 4]);
        Review::factory()->create(['venue_id' => $venue->id, 'rating' => 5]);

        $this->asUser($customer)
            ->getJson('/api/favorites')
            ->assertOk()
            ->assertJsonPath('data.0.min_price', 90000)
            ->assertJsonPath('data.0.rating_avg', 4.5)
            ->assertJsonPath('data.0.reviews_count', 2);
    }

    public function test_venue_without_reviews_has_no_rating(): void
    {
        $customer = User::factory()->create();
        $venue = $this->venue();

        Favorite::create(['user_id' => $customer->id, 'venue_id' => $venue->id]);

        $this->asUser($customer)
            ->getJson('/api/favorites')
            ->assertOk()
            ->assertJsonPath('data.0.rating_avg', null);
    }

    public function test_deactivated_venue_disappears_from_the_list(): void
    {
        $customer = User::factory()->create();
        $venue = $this->venue();

        Favorite::create(['user_id' => $customer->id, 'venue_id' => $venue->id]);
        $venue->update(['is_active' => false]);

        $this->asUser($customer)
            ->getJson('/api/favorites')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_inactive_venue_cannot_be_favorited(): void
    {
        $customer = User::factory()->create();
        $venue = $this->venue(['is_active' => false]);

        $this->asUser($customer)
            ->postJson("/api/venues/{$venue->id}/favorite")
            ->assertNotFound();
    }

    public function test_unknown_venue_returns_not_found(): void
    {
        $this->asUser(User::factory()->create())
            ->postJson('/api/venues/999999/favorite')
            ->assertNotFound();
    }

    public function test_list_is_empty_for_a_new_customer(): void
    {
        $this->asUser(User::factory()->create())
            ->getJson('/api/favorites')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_owner_cannot_use_favorites(): void
    {
        $venue = $this->venue();

        $this->asUser(User::factory()->owner()->create());

        $this->getJson('/api/favorites')->assertForbidden();
        $this->postJson("/api/venues/{$venue->id}/favorite")->assertForbidden();
    }

    public function test_guest_cannot_use_favorites(): void
    {
        $venue = $this->venue();

        $this->getJson('/api/favorites')->assertUnauthorized();
        $this->postJson("/api/venues/{$venue->id}/favorite")->assertUnauthorized();
    }
}