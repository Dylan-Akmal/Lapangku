<?php

namespace Tests\Feature\Catalog;

use App\Models\Court;
use App\Models\CourtClosure;
use App\Models\Venue;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBookings;
use Tests\TestCase;

class ShowAvailabilityTest extends TestCase
{
    use RefreshDatabase;
    use CreatesBookings;

    private const DAY = '2026-12-10';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-01 10:30:00');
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

    public function test_guests_can_see_availability(): void
    {
        $court = $this->court();

        $this->getJson("/api/courts/{$court->id}/availability?date=".self::DAY)
            ->assertOk()
            ->assertJsonPath('court.id', $court->id)
            ->assertJsonPath('court.name', $court->name)
            ->assertJsonPath('court.venue_id', $court->venue_id)
            ->assertJsonPath('date', self::DAY)
            ->assertJsonCount(14, 'slots')
            ->assertJsonStructure([
                'court' => ['id', 'name', 'venue_id'],
                'date',
                'slots' => ['*' => ['start', 'end', 'status', 'price']],
            ])
            ->assertJsonPath('slots.0.start', '08:00')
            ->assertJsonPath('slots.0.status', AvailabilityService::STATUS_AVAILABLE)
            ->assertJsonPath('slots.0.price', 150000);
    }

    public function test_closed_and_booked_slots_appear_in_the_response(): void
    {
        $court = $this->court();

        CourtClosure::factory()->create([
            'court_id' => $court->id,
            'start_at' => self::DAY.' 08:00',
            'end_at' => self::DAY.' 10:00',
        ]);
        $this->createBookingAt($court, self::DAY.' 14:00');

        $response = $this->getJson("/api/courts/{$court->id}/availability?date=".self::DAY)->assertOk();

        $statuses = collect($response->json('slots'))->pluck('status', 'start');

        $this->assertSame(AvailabilityService::STATUS_CLOSED, $statuses['08:00']);
        $this->assertSame(AvailabilityService::STATUS_CLOSED, $statuses['09:00']);
        $this->assertSame(AvailabilityService::STATUS_AVAILABLE, $statuses['10:00']);
        $this->assertSame(AvailabilityService::STATUS_BOOKED, $statuses['14:00']);
    }

    public function test_today_shows_past_slots(): void
    {
        $court = $this->court();

        $response = $this->getJson("/api/courts/{$court->id}/availability?date=2026-12-01")->assertOk();

        $statuses = collect($response->json('slots'))->pluck('status', 'start');

        $this->assertSame(AvailabilityService::STATUS_PAST, $statuses['10:00']);
        $this->assertSame(AvailabilityService::STATUS_AVAILABLE, $statuses['11:00']);
    }

    public function test_date_is_required(): void
    {
        $court = $this->court();

        $this->getJson("/api/courts/{$court->id}/availability")
            ->assertUnprocessable()
            ->assertJsonPath('errors.date.0', 'Tanggal wajib diisi.');
    }

    public function test_past_date_is_rejected(): void
    {
        $court = $this->court();

        $this->getJson("/api/courts/{$court->id}/availability?date=2026-11-30")
            ->assertUnprocessable()
            ->assertJsonPath('errors.date.0', 'Tanggal tidak boleh sebelum hari ini.');
    }

    public function test_date_beyond_thirty_days_is_rejected(): void
    {
        $court = $this->court();

        $this->getJson("/api/courts/{$court->id}/availability?date=2027-01-15")
            ->assertUnprocessable()
            ->assertJsonPath('errors.date.0', 'Tanggal paling jauh 30 hari ke depan.');
    }

    public function test_thirty_days_ahead_is_still_allowed(): void
    {
        $court = $this->court();

        $this->getJson("/api/courts/{$court->id}/availability?date=2026-12-31")
            ->assertOk();
    }

    public function test_date_format_is_validated(): void
    {
        $court = $this->court();

        $this->getJson("/api/courts/{$court->id}/availability?date=10-12-2026")
            ->assertUnprocessable()
            ->assertJsonPath('errors.date.0', 'Tanggal harus berformat TTTT-BB-HH, contoh 2026-12-10.');
    }

    public function test_inactive_court_returns_not_found(): void
    {
        $court = $this->court([], ['is_active' => false]);

        $this->getJson("/api/courts/{$court->id}/availability?date=".self::DAY)
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_court_of_inactive_venue_returns_not_found(): void
    {
        $court = $this->court(['is_active' => false]);

        $this->getJson("/api/courts/{$court->id}/availability?date=".self::DAY)
            ->assertNotFound();
    }

    public function test_unknown_court_returns_not_found(): void
    {
        $this->getJson('/api/courts/999999/availability?date='.self::DAY)
            ->assertNotFound();
    }

    public function test_non_numeric_court_id_returns_not_found(): void
    {
        $this->getJson('/api/courts/abc/availability?date='.self::DAY)
            ->assertNotFound();
    }
}