<?php

namespace Tests\Feature\Owner;

use App\Models\Court;
use App\Models\CourtPriceRule;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreatePriceRuleTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: Court} */
    private function ownerWithCourt(): array
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);

        return [$owner, $court];
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'day_type' => 'weekday',
            'start_time' => '17:00',
            'end_time' => '22:00',
            'price_per_hour' => 200000,
        ], $overrides);
    }

    public function test_owner_can_create_price_rule(): void
    {
        [$owner, $court] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/price-rules", $this->validPayload())
            ->assertCreated()
            ->assertJsonStructure([
                'price_rule' => ['id', 'court_id', 'day_type', 'start_time', 'end_time', 'price_per_hour'],
            ])
            ->assertJsonPath('price_rule.start_time', '17:00')
            ->assertJsonPath('price_rule.end_time', '22:00')
            ->assertJsonPath('price_rule.price_per_hour', 200000);

        $this->assertDatabaseHas('court_price_rules', [
            'court_id' => $court->id,
            'day_type' => 'weekday',
            'price_per_hour' => 200000,
        ]);
    }

    public function test_same_hours_are_allowed_for_a_different_day_type(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        CourtPriceRule::factory()->create(['court_id' => $court->id]);

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/price-rules", $this->validPayload([
                'day_type' => 'weekend',
            ]))
            ->assertCreated();
    }

    public function test_adjacent_ranges_are_allowed(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        CourtPriceRule::factory()->create([
            'court_id' => $court->id,
            'start_time' => '17:00',
            'end_time' => '20:00',
        ]);

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/price-rules", $this->validPayload([
                'start_time' => '20:00',
                'end_time' => '23:00',
            ]))
            ->assertCreated();
    }

    public function test_overlapping_ranges_are_rejected(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        CourtPriceRule::factory()->create([
            'court_id' => $court->id,
            'start_time' => '17:00',
            'end_time' => '22:00',
        ]);

        $cases = [
            ['17:00', '22:00'], // sama persis
            ['18:00', '20:00'], // di dalam aturan lama
            ['15:00', '23:00'], // membungkus aturan lama
            ['16:00', '18:00'], // menimpa bagian awal
            ['21:00', '23:00'], // menimpa bagian akhir
        ];

        $this->asUser($owner);

        foreach ($cases as [$start, $end]) {
            $this->postJson("/api/owner/courts/{$court->id}/price-rules", $this->validPayload([
                'start_time' => $start,
                'end_time' => $end,
            ]))
                ->assertUnprocessable()
                ->assertJsonPath(
                    'errors.start_time.0',
                    'Rentang jam bertabrakan dengan aturan harga lain pada jenis hari yang sama.'
                );
        }

        $this->assertDatabaseCount('court_price_rules', 1);
    }

    public function test_same_hours_are_allowed_on_another_court(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $otherCourt = Court::factory()->create(['venue_id' => $court->venue_id]);
        CourtPriceRule::factory()->create(['court_id' => $otherCourt->id]);

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/price-rules", $this->validPayload())
            ->assertCreated();
    }

    public function test_day_type_must_be_weekday_or_weekend(): void
    {
        [$owner, $court] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/price-rules", $this->validPayload([
                'day_type' => 'holiday',
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.day_type.0', 'Jenis hari harus weekday atau weekend.');
    }

    public function test_hours_must_be_whole_hours(): void
    {
        [$owner, $court] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/price-rules", $this->validPayload([
                'start_time' => '17:30',
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.start_time.0', 'Jam mulai harus tepat pada jam, contoh 17:00.');
    }

    public function test_end_time_must_be_after_start_time(): void
    {
        [$owner, $court] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/price-rules", $this->validPayload([
                'start_time' => '18:00',
                'end_time' => '17:00',
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.end_time.0', 'Jam selesai harus lebih besar dari jam mulai.');
    }

    public function test_price_must_be_at_least_one_thousand(): void
    {
        [$owner, $court] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/price-rules", $this->validPayload([
                'price_per_hour' => 500,
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.price_per_hour.0', 'Harga minimal Rp 1.000 per jam.');
    }

    public function test_required_fields_are_validated(): void
    {
        [$owner, $court] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/price-rules", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['day_type', 'start_time', 'end_time', 'price_per_hour']);
    }

    public function test_owner_cannot_create_rule_on_court_of_another_owner(): void
    {
        [$owner] = $this->ownerWithCourt();
        $courtOfOther = Court::factory()->create();

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$courtOfOther->id}/price-rules", $this->validPayload())
            ->assertNotFound();

        $this->assertDatabaseCount('court_price_rules', 0);
    }

    public function test_other_owner_gets_not_found_even_with_invalid_data(): void
    {
        [$owner] = $this->ownerWithCourt();
        $courtOfOther = Court::factory()->create();

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$courtOfOther->id}/price-rules", [])
            ->assertNotFound();
    }

    public function test_customer_cannot_create_price_rule(): void
    {
        $customer = User::factory()->create();
        $court = Court::factory()->create();

        $this->asUser($customer)
            ->postJson("/api/owner/courts/{$court->id}/price-rules", $this->validPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('court_price_rules', 0);
    }

    public function test_guest_cannot_create_price_rule(): void
    {
        $court = Court::factory()->create();

        $this->postJson("/api/owner/courts/{$court->id}/price-rules", $this->validPayload())
            ->assertUnauthorized();
    }
}