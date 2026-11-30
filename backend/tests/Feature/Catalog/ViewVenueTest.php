<?php

namespace Tests\Feature\Catalog;

use App\Models\Court;
use App\Models\Venue;
use App\Models\VenuePhoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCatalogData;
use Tests\TestCase;

class ViewVenueTest extends TestCase
{
    use RefreshDatabase;
    use CreatesCatalogData;

    public function test_guests_can_see_venue_detail_with_active_courts_only(): void
    {
        $venue = Venue::factory()->create([
            'latitude' => -6.9,
            'longitude' => 107.6,
        ]);

        Court::factory()->create(['venue_id' => $venue->id, 'name' => 'Lapangan B']);
        Court::factory()->create(['venue_id' => $venue->id, 'name' => 'Lapangan A']);
        Court::factory()->inactive()->create(['venue_id' => $venue->id, 'name' => 'Lapangan C']);

        $this->getJson("/api/venues/{$venue->id}")
            ->assertOk()
            ->assertJsonPath('venue.id', $venue->id)
            ->assertJsonPath('venue.latitude', -6.9)
            ->assertJsonPath('venue.longitude', 107.6)
            ->assertJsonCount(2, 'venue.courts')
            ->assertJsonPath('venue.courts.0.name', 'Lapangan A')
            ->assertJsonPath('venue.courts.1.name', 'Lapangan B')
            ->assertJsonStructure([
                'venue' => [
                    'id', 'name', 'slug', 'city', 'address', 'description', 'phone',
                    'latitude', 'longitude', 'open_time', 'close_time',
                    'cancellation_hours', 'min_price', 'rating_avg', 'reviews_count',
                    'sports', 'photos',
                    'courts' => ['*' => [
                        'id', 'name', 'surface', 'description', 'base_price_per_hour',
                        'sport_type' => ['id', 'name', 'slug'],
                    ]],
                ],
            ]);
    }

    public function test_payment_details_are_not_exposed(): void
    {
        $venue = $this->venueWithCourt();

        $this->getJson("/api/venues/{$venue->id}")
            ->assertOk()
            ->assertJsonMissingPath('venue.payment_account_number')
            ->assertJsonMissingPath('venue.payment_bank_name')
            ->assertJsonMissingPath('venue.payment_account_holder');
    }

    public function test_photos_are_listed_in_order(): void
    {
        $venue = $this->venueWithCourt();

        VenuePhoto::create(['venue_id' => $venue->id, 'path' => 'venues/kedua.jpg', 'sort_order' => 2]);
        VenuePhoto::create(['venue_id' => $venue->id, 'path' => 'venues/pertama.jpg', 'sort_order' => 1]);

        $this->getJson("/api/venues/{$venue->id}")
            ->assertOk()
            ->assertJsonCount(2, 'venue.photos')
            ->assertJsonPath('venue.photos.0.path', 'venues/pertama.jpg')
            ->assertJsonPath('venue.photos.1.path', 'venues/kedua.jpg');
    }

    public function test_rating_and_review_count_are_included(): void
    {
        $venue = $this->venueWithCourt();

        $this->addReview($venue, 5);
        $this->addReview($venue, 4);

        $this->getJson("/api/venues/{$venue->id}")
            ->assertOk()
            ->assertJsonPath('venue.rating_avg', 4.5)
            ->assertJsonPath('venue.reviews_count', 2);
    }

    public function test_venue_without_active_courts_can_still_be_viewed(): void
    {
        $venue = Venue::factory()->create();

        $this->getJson("/api/venues/{$venue->id}")
            ->assertOk()
            ->assertJsonCount(0, 'venue.courts');
    }

    public function test_inactive_venue_returns_not_found(): void
    {
        $venue = $this->venueWithCourt(['is_active' => false]);

        $this->getJson("/api/venues/{$venue->id}")
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_unknown_venue_returns_not_found(): void
    {
        $this->getJson('/api/venues/999999')->assertNotFound();
    }

    public function test_non_numeric_venue_id_returns_not_found(): void
    {
        $this->getJson('/api/venues/abc')->assertNotFound();
    }
}