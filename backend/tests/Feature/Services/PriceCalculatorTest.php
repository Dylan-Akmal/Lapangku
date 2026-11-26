<?php

namespace Tests\Feature\Services;

use App\Models\Court;
use App\Models\CourtPriceRule;
use App\Services\PriceCalculator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceCalculatorTest extends TestCase
{
    use RefreshDatabase;

    private PriceCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new PriceCalculator();
    }

    private function court(int $basePrice = 150000): Court
    {
        return Court::factory()->create(['base_price_per_hour' => $basePrice]);
    }

    private function rule(Court $court, array $attributes = []): CourtPriceRule
    {
        return CourtPriceRule::factory()->create(array_merge(
            ['court_id' => $court->id],
            $attributes
        ));
    }

    public function test_base_price_is_used_when_there_are_no_rules(): void
    {
        $court = $this->court();

        $total = $this->calculator->total($court, Carbon::parse('2026-11-23 10:00:00'), 3);

        $this->assertSame(450000, $total);
    }

    public function test_weekday_rule_applies_to_slots_inside_its_range(): void
    {
        $court = $this->court();
        $this->rule($court);

        // Contoh di SRS: Senin 18:00 sampai 20:00 = 2 x 200.000.
        $total = $this->calculator->total($court, Carbon::parse('2026-11-23 18:00:00'), 2);

        $this->assertSame(400000, $total);
    }

    public function test_rule_start_hour_is_inclusive(): void
    {
        $court = $this->court();
        $this->rule($court);

        $total = $this->calculator->total($court, Carbon::parse('2026-11-23 17:00:00'), 1);

        $this->assertSame(200000, $total);
    }

    public function test_rule_end_hour_is_exclusive(): void
    {
        $court = $this->court();
        $this->rule($court);

        $total = $this->calculator->total($court, Carbon::parse('2026-11-23 22:00:00'), 1);

        $this->assertSame(150000, $total);
    }

    public function test_booking_crossing_a_rule_boundary_mixes_prices(): void
    {
        $court = $this->court();
        $this->rule($court);

        $entering = $this->calculator->total($court, Carbon::parse('2026-11-23 16:00:00'), 2);
        $leaving = $this->calculator->total($court, Carbon::parse('2026-11-23 21:00:00'), 2);

        $this->assertSame(350000, $entering);
        $this->assertSame(350000, $leaving);
    }

    public function test_weekend_rule_applies_on_saturday_and_sunday(): void
    {
        $court = $this->court();
        $this->rule($court, [
            'day_type' => CourtPriceRule::DAY_WEEKEND,
            'start_time' => '08:00',
            'end_time' => '22:00',
            'price_per_hour' => 250000,
        ]);

        $saturday = $this->calculator->total($court, Carbon::parse('2026-11-28 10:00:00'), 1);
        $sunday = $this->calculator->total($court, Carbon::parse('2026-11-29 10:00:00'), 1);

        $this->assertSame(250000, $saturday);
        $this->assertSame(250000, $sunday);
    }

    public function test_weekend_rule_does_not_apply_on_weekdays(): void
    {
        $court = $this->court();
        $this->rule($court, [
            'day_type' => CourtPriceRule::DAY_WEEKEND,
            'start_time' => '08:00',
            'end_time' => '22:00',
            'price_per_hour' => 250000,
        ]);

        $total = $this->calculator->total($court, Carbon::parse('2026-11-23 10:00:00'), 1);

        $this->assertSame(150000, $total);
    }

    public function test_weekday_rule_does_not_apply_on_weekends(): void
    {
        $court = $this->court();
        $this->rule($court);

        $total = $this->calculator->total($court, Carbon::parse('2026-11-28 18:00:00'), 1);

        $this->assertSame(150000, $total);
    }

    public function test_rules_of_other_courts_are_ignored(): void
    {
        $court = $this->court();
        $otherCourt = $this->court(300000);
        $this->rule($otherCourt);

        $total = $this->calculator->total($court, Carbon::parse('2026-11-23 18:00:00'), 2);

        $this->assertSame(300000, $total);
    }

    public function test_slot_prices_returns_a_breakdown_per_hour(): void
    {
        $court = $this->court();
        $this->rule($court);

        $slots = $this->calculator->slotPrices($court, Carbon::parse('2026-11-23 16:00:00'), 3);

        $this->assertSame([
            ['start' => '2026-11-23 16:00:00', 'price' => 150000],
            ['start' => '2026-11-23 17:00:00', 'price' => 200000],
            ['start' => '2026-11-23 18:00:00', 'price' => 200000],
        ], $slots);
    }
}