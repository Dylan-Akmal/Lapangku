<?php

namespace Tests\Feature\Owner;

use App\Models\Court;
use App\Models\CourtPriceRule;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeletePriceRuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_delete_own_rule(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);
        $rule = CourtPriceRule::factory()->create(['court_id' => $court->id]);

        $this->asUser($owner)
            ->deleteJson("/api/owner/price-rules/{$rule->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Aturan harga berhasil dihapus.');

        $this->assertDatabaseMissing('court_price_rules', ['id' => $rule->id]);
    }

    public function test_rules_are_removed_when_their_court_is_deleted(): void
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);
        $rule = CourtPriceRule::factory()->create(['court_id' => $court->id]);

        $this->asUser($owner)
            ->deleteJson("/api/owner/courts/{$court->id}")
            ->assertOk();

        $this->assertDatabaseMissing('court_price_rules', ['id' => $rule->id]);
    }

    public function test_owner_cannot_delete_rule_of_another_owner(): void
    {
        $owner = User::factory()->owner()->create();
        $ruleOfOther = CourtPriceRule::factory()->create();

        $this->asUser($owner)
            ->deleteJson("/api/owner/price-rules/{$ruleOfOther->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('court_price_rules', ['id' => $ruleOfOther->id]);
    }

    public function test_unknown_rule_returns_not_found(): void
    {
        $owner = User::factory()->owner()->create();

        $this->asUser($owner)
            ->deleteJson('/api/owner/price-rules/999999')
            ->assertNotFound();
    }

    public function test_customer_cannot_delete_price_rule(): void
    {
        $customer = User::factory()->create();
        $rule = CourtPriceRule::factory()->create();

        $this->asUser($customer)
            ->deleteJson("/api/owner/price-rules/{$rule->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('court_price_rules', ['id' => $rule->id]);
    }

    public function test_guest_cannot_delete_price_rule(): void
    {
        $rule = CourtPriceRule::factory()->create();

        $this->deleteJson("/api/owner/price-rules/{$rule->id}")->assertUnauthorized();
    }
}