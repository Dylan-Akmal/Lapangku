<?php

namespace Tests\Feature\Owner;

use App\Models\Court;
use App\Models\CourtPriceRule;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdatePriceRuleTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: Court, 2: CourtPriceRule} */
    private function ownerWithRule(): array
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);
        $rule = CourtPriceRule::factory()->create(['court_id' => $court->id]);

        return [$owner, $court, $rule];
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'day_type' => 'weekday',
            'start_time' => '18:00',
            'end_time' => '21:00',
            'price_per_hour' => 225000,
        ], $overrides);
    }

    public function test_owner_can_update_own_rule(): void
    {
        [$owner, , $rule] = $this->ownerWithRule();

        $this->asUser($owner)
            ->putJson("/api/owner/price-rules/{$rule->id}", $this->validPayload())
            ->assertOk()
            ->assertJsonPath('price_rule.start_time', '18:00')
            ->assertJsonPath('price_rule.end_time', '21:00')
            ->assertJsonPath('price_rule.price_per_hour', 225000);

        $this->assertDatabaseHas('court_price_rules', [
            'id' => $rule->id,
            'price_per_hour' => 225000,
        ]);
    }

    public function test_rule_can_extend_its_own_range_without_clashing_with_itself(): void
    {
        [$owner, , $rule] = $this->ownerWithRule();

        $this->asUser($owner)
            ->putJson("/api/owner/price-rules/{$rule->id}", $this->validPayload([
                'start_time' => '17:00',
                'end_time' => '23:00',
            ]))
            ->assertOk()
            ->assertJsonPath('price_rule.end_time', '23:00');
    }

    public function test_rule_cannot_overlap_another_rule_of_the_same_day_type(): void
    {
        [$owner, $court, $rule] = $this->ownerWithRule();
        $morning = CourtPriceRule::factory()->create([
            'court_id' => $court->id,
            'start_time' => '08:00',
            'end_time' => '12:00',
        ]);

        $this->asUser($owner)
            ->putJson("/api/owner/price-rules/{$morning->id}", $this->validPayload([
                'start_time' => '10:00',
                'end_time' => '18:00',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_time']);

        $this->assertDatabaseHas('court_price_rules', [
            'id' => $morning->id,
            'start_time' => '08:00:00',
        ]);
    }

    public function test_invalid_data_is_rejected(): void
    {
        [$owner, , $rule] = $this->ownerWithRule();

        $this->asUser($owner)
            ->putJson("/api/owner/price-rules/{$rule->id}", $this->validPayload([
                'price_per_hour' => 500,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['price_per_hour']);
    }

    public function test_owner_cannot_update_rule_of_another_owner(): void
    {
        [$owner] = $this->ownerWithRule();
        $ruleOfOther = CourtPriceRule::factory()->create();

        $this->asUser($owner)
            ->putJson("/api/owner/price-rules/{$ruleOfOther->id}", $this->validPayload())
            ->assertNotFound();

        $this->assertDatabaseHas('court_price_rules', [
            'id' => $ruleOfOther->id,
            'price_per_hour' => 200000,
        ]);
    }

    public function test_other_owner_gets_not_found_even_with_invalid_data(): void
    {
        [$owner] = $this->ownerWithRule();
        $ruleOfOther = CourtPriceRule::factory()->create();

        $this->asUser($owner)
            ->putJson("/api/owner/price-rules/{$ruleOfOther->id}", [])
            ->assertNotFound();
    }

    public function test_customer_cannot_update_price_rule(): void
    {
        $customer = User::factory()->create();
        $rule = CourtPriceRule::factory()->create();

        $this->asUser($customer)
            ->putJson("/api/owner/price-rules/{$rule->id}", $this->validPayload())
            ->assertForbidden();
    }

    public function test_guest_cannot_update_price_rule(): void
    {
        $rule = CourtPriceRule::factory()->create();

        $this->putJson("/api/owner/price-rules/{$rule->id}", $this->validPayload())
            ->assertUnauthorized();
    }
}