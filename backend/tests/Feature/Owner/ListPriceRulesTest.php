<?php

namespace Tests\Feature\Owner;

use App\Models\Court;
use App\Models\CourtPriceRule;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListPriceRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_rules_ordered_by_day_type_then_start_time(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);

        CourtPriceRule::factory()->weekend()->create(['court_id' => $court->id]);
        CourtPriceRule::factory()->create([
            'court_id' => $court->id,
            'start_time' => '17:00',
            'end_time' => '22:00',
        ]);
        CourtPriceRule::factory()->create([
            'court_id' => $court->id,
            'start_time' => '08:00',
            'end_time' => '12:00',
        ]);

        $this->asUser($owner)
            ->getJson("/api/owner/courts/{$court->id}/price-rules")
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.day_type', 'weekday')
            ->assertJsonPath('data.0.start_time', '08:00')
            ->assertJsonPath('data.1.day_type', 'weekday')
            ->assertJsonPath('data.1.start_time', '17:00')
            ->assertJsonPath('data.2.day_type', 'weekend')
            ->assertJsonStructure([
                'data' => ['*' => ['id', 'court_id', 'day_type', 'start_time', 'end_time', 'price_per_hour']],
            ]);
    }

    public function test_list_only_contains_rules_of_the_requested_court(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);
        $otherCourt = Court::factory()->create(['venue_id' => $venue->id]);

        CourtPriceRule::factory()->create(['court_id' => $court->id]);
        CourtPriceRule::factory()->create(['court_id' => $otherCourt->id]);

        $this->asUser($owner)
            ->getJson("/api/owner/courts/{$court->id}/price-rules")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_owner_cannot_list_rules_of_another_owners_court(): void
    {
        $owner = User::factory()->owner()->create();
        $courtOfOther = Court::factory()->create();

        $this->asUser($owner)
            ->getJson("/api/owner/courts/{$courtOfOther->id}/price-rules")
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_unknown_court_returns_not_found(): void
    {
        $owner = User::factory()->owner()->create();

        $this->asUser($owner)
            ->getJson('/api/owner/courts/999999/price-rules')
            ->assertNotFound();
    }

    public function test_customer_cannot_list_price_rules(): void
    {
        $customer = User::factory()->create();
        $court = Court::factory()->create();

        $this->asUser($customer)
            ->getJson("/api/owner/courts/{$court->id}/price-rules")
            ->assertForbidden();
    }

    public function test_guest_cannot_list_price_rules(): void
    {
        $court = Court::factory()->create();

        $this->getJson("/api/owner/courts/{$court->id}/price-rules")->assertUnauthorized();
    }
}