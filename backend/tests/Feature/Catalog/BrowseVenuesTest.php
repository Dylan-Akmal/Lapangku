<?php

namespace Tests\Feature\Catalog;

use App\Models\Court;
use App\Models\SportType;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCatalogData;
use Tests\TestCase;

class BrowseVenuesTest extends TestCase
{
    use RefreshDatabase;
    use CreatesCatalogData;

    public function test_guests_can_browse_active_venues(): void
    {
        $this->venueWithCourt(['name' => 'GOR Satu', 'slug' => 'gor-satu']);
        $this->venueWithCourt(['name' => 'GOR Dua', 'slug' => 'gor-dua']);

        $this->getJson('/api/venues')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => ['*' => [
                    'id', 'name', 'slug', 'city', 'address', 'cover_path',
                    'open_time', 'close_time', 'min_price', 'rating_avg',
                    'reviews_count', 'sports',
                ]],
                'links',
                'meta',
            ]);
    }

    public function test_payment_details_are_not_exposed(): void
    {
        $this->venueWithCourt();

        $this->getJson('/api/venues')
            ->assertOk()
            ->assertJsonMissingPath('data.0.payment_account_number')
            ->assertJsonMissingPath('data.0.payment_bank_name')
            ->assertJsonMissingPath('data.0.payment_account_holder');
    }

    public function test_inactive_venues_are_hidden(): void
    {
        $visible = $this->venueWithCourt();
        $this->venueWithCourt(['is_active' => false]);

        $this->getJson('/api/venues')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $visible->id);
    }

    public function test_venues_without_active_courts_are_hidden(): void
    {
        $visible = $this->venueWithCourt();

        Venue::factory()->create(); // tanpa lapangan sama sekali

        $onlyInactive = Venue::factory()->create();
        Court::factory()->inactive()->create(['venue_id' => $onlyInactive->id]);

        $this->getJson('/api/venues')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $visible->id);
    }

    public function test_min_price_is_the_cheapest_active_court(): void
    {
        $venue = Venue::factory()->create();
        Court::factory()->create(['venue_id' => $venue->id, 'base_price_per_hour' => 200000]);
        Court::factory()->create(['venue_id' => $venue->id, 'base_price_per_hour' => 100000]);
        Court::factory()->inactive()->create(['venue_id' => $venue->id, 'base_price_per_hour' => 50000]);

        $this->getJson('/api/venues')
            ->assertOk()
            ->assertJsonPath('data.0.min_price', 100000);
    }

    public function test_sports_are_listed_once_and_sorted_by_name(): void
    {
        $futsal = SportType::factory()->create(['name' => 'Futsal', 'slug' => 'futsal']);
        $badminton = SportType::factory()->create(['name' => 'Badminton', 'slug' => 'badminton']);

        $venue = Venue::factory()->create();
        Court::factory()->count(2)->create(['venue_id' => $venue->id, 'sport_type_id' => $futsal->id]);
        Court::factory()->create(['venue_id' => $venue->id, 'sport_type_id' => $badminton->id]);

        $this->getJson('/api/venues')
            ->assertOk()
            ->assertJsonCount(2, 'data.0.sports')
            ->assertJsonPath('data.0.sports.0.name', 'Badminton')
            ->assertJsonPath('data.0.sports.1.name', 'Futsal')
            ->assertJsonStructure(['data' => ['*' => ['sports' => ['*' => ['id', 'name', 'slug']]]]]);
    }

    public function test_inactive_courts_do_not_add_sports(): void
    {
        $futsal = SportType::factory()->create(['name' => 'Futsal', 'slug' => 'futsal']);
        $badminton = SportType::factory()->create(['name' => 'Badminton', 'slug' => 'badminton']);

        $venue = Venue::factory()->create();
        Court::factory()->create(['venue_id' => $venue->id, 'sport_type_id' => $futsal->id]);
        Court::factory()->inactive()->create(['venue_id' => $venue->id, 'sport_type_id' => $badminton->id]);

        $this->getJson('/api/venues')
            ->assertOk()
            ->assertJsonCount(1, 'data.0.sports')
            ->assertJsonPath('data.0.sports.0.name', 'Futsal');
    }

    public function test_search_filters_by_name(): void
    {
        $this->venueWithCourt(['name' => 'GOR Alpha', 'slug' => 'gor-alpha']);
        $this->venueWithCourt(['name' => 'GOR Beta', 'slug' => 'gor-beta']);

        $this->getJson('/api/venues?search=Alpha')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'GOR Alpha');
    }

    public function test_city_filter_matches_exact_city(): void
    {
        $this->venueWithCourt(['city' => 'Bandung']);
        $this->venueWithCourt(['city' => 'Surabaya']);

        $this->getJson('/api/venues?city=Surabaya')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.city', 'Surabaya');
    }

    public function test_sport_filter_matches_venues_with_that_sport(): void
    {
        $futsal = SportType::factory()->create(['name' => 'Futsal', 'slug' => 'futsal']);
        $badminton = SportType::factory()->create(['name' => 'Badminton', 'slug' => 'badminton']);

        $futsalVenue = $this->venueWithCourt([], ['sport_type_id' => $futsal->id]);
        $this->venueWithCourt([], ['sport_type_id' => $badminton->id]);

        $this->getJson('/api/venues?sport=futsal')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $futsalVenue->id);
    }

    public function test_sport_filter_ignores_inactive_courts(): void
    {
        $futsal = SportType::factory()->create(['name' => 'Futsal', 'slug' => 'futsal']);
        $badminton = SportType::factory()->create(['name' => 'Badminton', 'slug' => 'badminton']);

        $withActiveFutsal = $this->venueWithCourt([], ['sport_type_id' => $futsal->id]);

        $withInactiveFutsal = $this->venueWithCourt([], ['sport_type_id' => $badminton->id]);
        Court::factory()->inactive()->create([
            'venue_id' => $withInactiveFutsal->id,
            'sport_type_id' => $futsal->id,
        ]);

        $this->getJson('/api/venues?sport=futsal')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $withActiveFutsal->id);
    }

    public function test_filters_can_be_combined(): void
    {
        $futsal = SportType::factory()->create(['name' => 'Futsal', 'slug' => 'futsal']);
        $badminton = SportType::factory()->create(['name' => 'Badminton', 'slug' => 'badminton']);

        $match = $this->venueWithCourt(['city' => 'Bandung'], ['sport_type_id' => $futsal->id]);
        $this->venueWithCourt(['city' => 'Surabaya'], ['sport_type_id' => $futsal->id]);
        $this->venueWithCourt(['city' => 'Bandung'], ['sport_type_id' => $badminton->id]);

        $this->getJson('/api/venues?city=Bandung&sport=futsal')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_sort_by_price_puts_the_cheapest_venue_first(): void
    {
        $expensive = $this->venueWithCourt([], ['base_price_per_hour' => 150000]);
        $cheapest = $this->venueWithCourt([], ['base_price_per_hour' => 80000]);
        $middle = $this->venueWithCourt([], ['base_price_per_hour' => 120000]);

        $this->getJson('/api/venues?sort=price')
            ->assertOk()
            ->assertJsonPath('data.0.id', $cheapest->id)
            ->assertJsonPath('data.1.id', $middle->id)
            ->assertJsonPath('data.2.id', $expensive->id);
    }

    public function test_sort_by_rating_puts_the_best_rated_venue_first_and_unrated_last(): void
    {
        $best = $this->venueWithCourt();
        $worse = $this->venueWithCourt();
        $unrated = $this->venueWithCourt();

        $this->addReview($best, 5);
        $this->addReview($best, 4);
        $this->addReview($worse, 2);
        $this->addReview($worse, 3);

        $this->getJson('/api/venues?sort=rating')
            ->assertOk()
            ->assertJsonPath('data.0.id', $best->id)
            ->assertJsonPath('data.0.rating_avg', 4.5)
            ->assertJsonPath('data.1.id', $worse->id)
            ->assertJsonPath('data.1.rating_avg', 2.5)
            ->assertJsonPath('data.2.id', $unrated->id)
            ->assertJsonPath('data.2.rating_avg', null);
    }

    public function test_rating_is_rounded_to_one_decimal_and_reviews_are_counted(): void
    {
        $venue = $this->venueWithCourt();

        $this->addReview($venue, 5);
        $this->addReview($venue, 4);
        $this->addReview($venue, 4);

        $this->getJson('/api/venues')
            ->assertOk()
            ->assertJsonPath('data.0.rating_avg', 4.3)
            ->assertJsonPath('data.0.reviews_count', 3);
    }

    public function test_venue_without_reviews_has_no_rating(): void
    {
        $this->venueWithCourt();

        $this->getJson('/api/venues')
            ->assertOk()
            ->assertJsonPath('data.0.rating_avg', null)
            ->assertJsonPath('data.0.reviews_count', 0);
    }

    public function test_default_order_is_newest_first(): void
    {
        $older = $this->venueWithCourt();
        $newer = $this->venueWithCourt();

        $this->getJson('/api/venues')
            ->assertOk()
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id);
    }

    public function test_unknown_sort_value_is_rejected(): void
    {
        $this->getJson('/api/venues?sort=termurah')
            ->assertUnprocessable()
            ->assertJsonPath('errors.sort.0', 'Urutan harus salah satu dari: newest, rating, price.');
    }

    public function test_results_are_paginated_by_ten(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->venueWithCourt();
        }

        $this->getJson('/api/venues')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson('/api/venues?page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}