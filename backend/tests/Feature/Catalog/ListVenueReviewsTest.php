<?php

namespace Tests\Feature\Catalog;

use App\Models\Court;
use App\Models\Review;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListVenueReviewsTest extends TestCase
{
    use RefreshDatabase;

    private function venueWithCourt(array $attributes = []): Venue
    {
        $venue = Venue::factory()->create($attributes);
        Court::factory()->create(['venue_id' => $venue->id]);

        return $venue;
    }

    public function test_guests_can_read_reviews_newest_first(): void
    {
        $venue = $this->venueWithCourt();

        $older = Review::factory()->create([
            'venue_id' => $venue->id,
            'created_at' => now()->subDays(3),
        ]);
        $newer = Review::factory()->create([
            'venue_id' => $venue->id,
            'created_at' => now()->subDay(),
        ]);

        $this->getJson("/api/venues/{$venue->id}/reviews")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonStructure([
                'data' => ['*' => ['id', 'rating', 'comment', 'user_name', 'created_at']],
                'links',
                'meta',
            ]);
    }

    public function test_reviewer_name_is_included(): void
    {
        $venue = $this->venueWithCourt();
        $reviewer = User::factory()->create(['name' => 'Leeah']);

        Review::factory()->create(['venue_id' => $venue->id, 'user_id' => $reviewer->id]);

        $this->getJson("/api/venues/{$venue->id}/reviews")
            ->assertOk()
            ->assertJsonPath('data.0.user_name', 'Leeah');
    }

    public function test_only_reviews_of_the_requested_venue_are_listed(): void
    {
        $venue = $this->venueWithCourt();
        $otherVenue = $this->venueWithCourt();

        Review::factory()->create(['venue_id' => $venue->id]);
        Review::factory()->count(2)->create(['venue_id' => $otherVenue->id]);

        $this->getJson("/api/venues/{$venue->id}/reviews")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_venue_without_reviews_returns_an_empty_list(): void
    {
        $venue = $this->venueWithCourt();

        $this->getJson("/api/venues/{$venue->id}/reviews")
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_reviews_are_paginated_by_ten(): void
    {
        $venue = $this->venueWithCourt();
        Review::factory()->count(12)->create(['venue_id' => $venue->id]);

        $this->getJson("/api/venues/{$venue->id}/reviews")
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 12);

        $this->getJson("/api/venues/{$venue->id}/reviews?page=2")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_inactive_venue_returns_not_found(): void
    {
        $venue = $this->venueWithCourt(['is_active' => false]);
        Review::factory()->create(['venue_id' => $venue->id]);

        $this->getJson("/api/venues/{$venue->id}/reviews")->assertNotFound();
    }

    public function test_unknown_venue_returns_not_found(): void
    {
        $this->getJson('/api/venues/999999/reviews')->assertNotFound();
    }
}