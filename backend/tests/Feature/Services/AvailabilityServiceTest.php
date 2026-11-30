<?php

namespace Tests\Feature\Services;

use App\Models\Court;
use App\Models\CourtClosure;
use App\Models\CourtPriceRule;
use App\Models\Venue;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBookings;
use Tests\TestCase;

class AvailabilityServiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesBookings;

    private AvailabilityService $availability;

    /** Hari uji: Kamis 10 Desember 2026 (hari kerja). */
    private const DAY = '2026-12-10';

    protected function setUp(): void
    {
        parent::setUp();

        // Kunci waktu agar status "past" dapat diuji dengan pasti.
        Carbon::setTestNow('2026-12-01 10:30:00');

        $this->availability = app(AvailabilityService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function court(array $venue = [], array $court = []): Court
    {
        $venue = Venue::factory()->create(array_merge([
            'open_time' => '08:00',
            'close_time' => '22:00',
        ], $venue));

        return Court::factory()->create(array_merge([
            'venue_id' => $venue->id,
            'base_price_per_hour' => 150000,
        ], $court));
    }

    /** @return array<int, array{start: string, end: string, status: string, price: int}> */
    private function slotsFor(Court $court, string $day = self::DAY): array
    {
        return $this->availability->forDay($court, Carbon::parse($day));
    }

    private function slotAt(array $slots, string $start): array
    {
        foreach ($slots as $slot) {
            if ($slot['start'] === $start) {
                return $slot;
            }
        }

        $this->fail("Slot {$start} tidak ditemukan.");
    }

    public function test_slots_cover_opening_hours(): void
    {
        $slots = $this->slotsFor($this->court());

        $this->assertCount(14, $slots);
        $this->assertSame('08:00', $slots[0]['start']);
        $this->assertSame('09:00', $slots[0]['end']);
        $this->assertSame('21:00', $slots[13]['start']);
        $this->assertSame('22:00', $slots[13]['end']);
    }

    public function test_all_slots_are_available_by_default(): void
    {
        $slots = $this->slotsFor($this->court());

        foreach ($slots as $slot) {
            $this->assertSame(AvailabilityService::STATUS_AVAILABLE, $slot['status']);
            $this->assertSame(150000, $slot['price']);
        }
    }

    public function test_partial_opening_hours_are_rounded_inward(): void
    {
        $court = $this->court(['open_time' => '08:30', 'close_time' => '22:30']);

        $slots = $this->slotsFor($court);

        $this->assertSame('09:00', $slots[0]['start']);
        $this->assertSame('22:00', end($slots)['end']);
    }

    public function test_venue_without_full_hour_has_no_slots(): void
    {
        $court = $this->court(['open_time' => '08:10', 'close_time' => '08:50']);

        $this->assertSame([], $this->slotsFor($court));
    }

    public function test_prices_follow_price_rules(): void
    {
        $court = $this->court();
        CourtPriceRule::factory()->create([
            'court_id' => $court->id,
            'start_time' => '17:00',
            'end_time' => '22:00',
            'price_per_hour' => 200000,
        ]);

        $slots = $this->slotsFor($court);

        $this->assertSame(150000, $this->slotAt($slots, '16:00')['price']);
        $this->assertSame(200000, $this->slotAt($slots, '17:00')['price']);
        $this->assertSame(200000, $this->slotAt($slots, '21:00')['price']);
    }

    public function test_weekend_prices_apply_on_saturday(): void
    {
        $court = $this->court();
        CourtPriceRule::factory()->weekend()->create([
            'court_id' => $court->id,
            'start_time' => '08:00',
            'end_time' => '22:00',
            'price_per_hour' => 250000,
        ]);

        // 12 Desember 2026 adalah hari Sabtu.
        $slots = $this->slotsFor($court, '2026-12-12');

        $this->assertSame(250000, $this->slotAt($slots, '10:00')['price']);
    }

    public function test_closed_slots_are_marked(): void
    {
        $court = $this->court();
        CourtClosure::factory()->create([
            'court_id' => $court->id,
            'start_at' => self::DAY.' 08:00',
            'end_at' => self::DAY.' 12:00',
        ]);

        $slots = $this->slotsFor($court);

        foreach (['08:00', '09:00', '10:00', '11:00'] as $start) {
            $this->assertSame(
                AvailabilityService::STATUS_CLOSED,
                $this->slotAt($slots, $start)['status']
            );
        }

        $this->assertSame(
            AvailabilityService::STATUS_AVAILABLE,
            $this->slotAt($slots, '12:00')['status']
        );
    }

    public function test_closure_on_another_court_does_not_affect_this_one(): void
    {
        $court = $this->court();
        $otherCourt = Court::factory()->create(['venue_id' => $court->venue_id]);

        CourtClosure::factory()->create([
            'court_id' => $otherCourt->id,
            'start_at' => self::DAY.' 08:00',
            'end_at' => self::DAY.' 12:00',
        ]);

        $this->assertSame(
            AvailabilityService::STATUS_AVAILABLE,
            $this->slotAt($this->slotsFor($court), '09:00')['status']
        );
    }

    public function test_booked_slots_are_marked(): void
    {
        $court = $this->court();
        $this->createBookingAt($court, self::DAY.' 14:00', 2);

        $slots = $this->slotsFor($court);

        $this->assertSame(AvailabilityService::STATUS_BOOKED, $this->slotAt($slots, '14:00')['status']);
        $this->assertSame(AvailabilityService::STATUS_BOOKED, $this->slotAt($slots, '15:00')['status']);
        $this->assertSame(AvailabilityService::STATUS_AVAILABLE, $this->slotAt($slots, '13:00')['status']);
        $this->assertSame(AvailabilityService::STATUS_AVAILABLE, $this->slotAt($slots, '16:00')['status']);
    }

    public function test_booking_on_another_day_does_not_affect_this_day(): void
    {
        $court = $this->court();
        $this->createBookingAt($court, '2026-12-11 14:00');

        $this->assertSame(
            AvailabilityService::STATUS_AVAILABLE,
            $this->slotAt($this->slotsFor($court), '14:00')['status']
        );
    }

    public function test_closed_wins_over_booked(): void
    {
        $court = $this->court();
        $this->createBookingAt($court, self::DAY.' 09:00');
        CourtClosure::factory()->create([
            'court_id' => $court->id,
            'start_at' => self::DAY.' 08:00',
            'end_at' => self::DAY.' 12:00',
        ]);

        $this->assertSame(
            AvailabilityService::STATUS_CLOSED,
            $this->slotAt($this->slotsFor($court), '09:00')['status']
        );
    }

    public function test_past_slots_are_marked_for_today(): void
    {
        $court = $this->court();

        // Sekarang 1 Desember 2026 pukul 10:30.
        $slots = $this->slotsFor($court, '2026-12-01');

        $this->assertSame(AvailabilityService::STATUS_PAST, $this->slotAt($slots, '09:00')['status']);
        $this->assertSame(AvailabilityService::STATUS_PAST, $this->slotAt($slots, '10:00')['status']);
        $this->assertSame(AvailabilityService::STATUS_AVAILABLE, $this->slotAt($slots, '11:00')['status']);
    }

    public function test_past_wins_over_closed_and_booked(): void
    {
        $court = $this->court();
        $this->createBookingAt($court, '2026-12-01 09:00');
        CourtClosure::factory()->create([
            'court_id' => $court->id,
            'start_at' => '2026-12-01 08:00',
            'end_at' => '2026-12-01 12:00',
        ]);

        $slots = $this->slotsFor($court, '2026-12-01');

        $this->assertSame(AvailabilityService::STATUS_PAST, $this->slotAt($slots, '09:00')['status']);
        $this->assertSame(AvailabilityService::STATUS_CLOSED, $this->slotAt($slots, '11:00')['status']);
    }

    public function test_future_day_has_no_past_slots(): void
    {
        $slots = $this->slotsFor($this->court());

        foreach ($slots as $slot) {
            $this->assertNotSame(AvailabilityService::STATUS_PAST, $slot['status']);
        }
    }
}