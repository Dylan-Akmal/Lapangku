<?php

namespace Tests\Feature\Catalog;

use App\Models\Court;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCatalogData;
use Tests\TestCase;

class ListCitiesTest extends TestCase
{
    use RefreshDatabase;
    use CreatesCatalogData;

    public function test_cities_are_unique_and_sorted(): void
    {
        $this->venueWithCourt(['city' => 'Surabaya']);
        $this->venueWithCourt(['city' => 'Bandung']);
        $this->venueWithCourt(['city' => 'Surabaya']);

        $this->getJson('/api/cities')
            ->assertOk()
            ->assertExactJson(['data' => ['Bandung', 'Surabaya']]);
    }

    public function test_inactive_venues_and_venues_without_active_courts_are_excluded(): void
    {
        $this->venueWithCourt(['city' => 'Bandung']);
        $this->venueWithCourt(['city' => 'Medan', 'is_active' => false]);
        Venue::factory()->create(['city' => 'Makassar']);

        $onlyInactive = Venue::factory()->create(['city' => 'Semarang']);
        Court::factory()->inactive()->create(['venue_id' => $onlyInactive->id]);

        $this->getJson('/api/cities')
            ->assertOk()
            ->assertExactJson(['data' => ['Bandung']]);
    }

    public function test_list_is_empty_when_there_are_no_venues(): void
    {
        $this->getJson('/api/cities')
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }
}