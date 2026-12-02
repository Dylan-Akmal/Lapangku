<?php

namespace Tests\Feature\Owner;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthlyReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Tempat dengan jam buka 08:00 sampai 22:00, berarti 14 jam per hari per lapangan.
     *
     * @return array{0: User, 1: Venue, 2: Court}
     */
    private function ownerWithCourt(): array
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create([
            'owner_id' => $owner->id,
            'open_time' => '08:00',
            'close_time' => '22:00',
        ]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);

        return [$owner, $venue, $court];
    }

    public function test_report_defaults_to_the_current_month(): void
    {
        [$owner] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->getJson('/api/owner/reports/monthly')
            ->assertOk()
            ->assertJsonPath('report.period.year', 2026)
            ->assertJsonPath('report.period.month', 12)
            ->assertJsonPath('report.period.start_date', '2026-12-01')
            ->assertJsonPath('report.period.end_date', '2026-12-31')
            ->assertJsonStructure([
                'report' => [
                    'period', 'revenue', 'bookings_count', 'hours_booked',
                    'bookings_by_status', 'occupancy_rate', 'per_court',
                ],
            ]);
    }

    public function test_revenue_and_hours_count_only_earning_statuses(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        Booking::factory()->confirmed()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-05',
            'duration_hours' => 2,
            'total_price' => 300000,
        ]);
        Booking::factory()->completed()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-06',
            'duration_hours' => 1,
            'total_price' => 150000,
        ]);
        Booking::factory()->cancelled()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-07',
            'duration_hours' => 4,
            'total_price' => 600000,
        ]);
        Booking::factory()->expired()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-08',
            'duration_hours' => 3,
            'total_price' => 450000,
        ]);

        $this->asUser($owner)
            ->getJson('/api/owner/reports/monthly')
            ->assertOk()
            ->assertJsonPath('report.revenue', 450000)
            ->assertJsonPath('report.bookings_count', 2)
            ->assertJsonPath('report.hours_booked', 3);
    }

    public function test_all_statuses_are_listed_even_when_zero(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        Booking::factory()->confirmed()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-05',
        ]);
        Booking::factory()->cancelled()->count(2)->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-06',
        ]);

        $this->asUser($owner)
            ->getJson('/api/owner/reports/monthly')
            ->assertOk()
            ->assertJsonPath('report.bookings_by_status.confirmed', 1)
            ->assertJsonPath('report.bookings_by_status.cancelled', 2)
            ->assertJsonPath('report.bookings_by_status.pending_payment', 0)
            ->assertJsonPath('report.bookings_by_status.completed', 0)
            ->assertJsonPath('report.bookings_by_status.expired', 0);
    }

    public function test_other_months_are_excluded(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        Booking::factory()->completed()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-11-15',
            'total_price' => 400000,
            'duration_hours' => 2,
        ]);

        $this->asUser($owner);

        $this->getJson('/api/owner/reports/monthly')
            ->assertOk()
            ->assertJsonPath('report.revenue', 0);

        $this->getJson('/api/owner/reports/monthly?year=2026&month=11')
            ->assertOk()
            ->assertJsonPath('report.period.month', 11)
            ->assertJsonPath('report.revenue', 400000);
    }

    public function test_occupancy_rate_is_calculated_from_open_hours(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        // Tersedia: 14 jam x 1 lapangan x 31 hari = 434 jam.
        // Terpakai: 2 + 2 = 4 jam, jadi 4 / 434 = 0,9 persen.
        Booking::factory()->confirmed()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-05',
            'duration_hours' => 2,
        ]);
        Booking::factory()->completed()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-06',
            'duration_hours' => 2,
        ]);

        $this->asUser($owner)
            ->getJson('/api/owner/reports/monthly')
            ->assertOk()
            ->assertJsonPath('report.occupancy_rate', 0.9);
    }

    public function test_occupancy_is_zero_without_courts(): void
    {
        $owner = User::factory()->owner()->create();
        Venue::factory()->create(['owner_id' => $owner->id]);

        $this->asUser($owner)
            ->getJson('/api/owner/reports/monthly')
            ->assertOk()
            ->assertJsonPath('report.occupancy_rate', 0);
    }

    public function test_per_court_breakdown_is_sorted_by_revenue(): void
    {
        [$owner, $venue, $cheapCourt] = $this->ownerWithCourt();
        $busyCourt = Court::factory()->create(['venue_id' => $venue->id]);

        Booking::factory()->confirmed()->create([
            'court_id' => $cheapCourt->id,
            'booking_date' => '2026-12-05',
            'duration_hours' => 1,
            'total_price' => 100000,
        ]);
        Booking::factory()->confirmed()->create([
            'court_id' => $busyCourt->id,
            'booking_date' => '2026-12-05',
            'duration_hours' => 3,
            'total_price' => 500000,
        ]);

        $response = $this->asUser($owner)
            ->getJson('/api/owner/reports/monthly')
            ->assertOk()
            ->assertJsonCount(2, 'report.per_court')
            ->assertJsonPath('report.per_court.0.court_id', $busyCourt->id)
            ->assertJsonPath('report.per_court.0.revenue', 500000)
            ->assertJsonPath('report.per_court.0.hours_booked', 3)
            ->assertJsonPath('report.per_court.1.court_id', $cheapCourt->id)
            ->assertJsonPath('report.per_court.1.revenue', 100000);

        $this->assertSame($venue->name, $response->json('report.per_court.0.venue_name'));
    }

    public function test_courts_without_bookings_appear_with_zeroes(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->getJson('/api/owner/reports/monthly')
            ->assertOk()
            ->assertJsonCount(1, 'report.per_court')
            ->assertJsonPath('report.per_court.0.court_id', $court->id)
            ->assertJsonPath('report.per_court.0.revenue', 0)
            ->assertJsonPath('report.per_court.0.bookings_count', 0);
    }

    public function test_report_can_be_filtered_by_venue(): void
    {
        [$owner, $venue, $court] = $this->ownerWithCourt();
        $otherVenue = Venue::factory()->create(['owner_id' => $owner->id]);
        $otherCourt = Court::factory()->create(['venue_id' => $otherVenue->id]);

        Booking::factory()->confirmed()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-05',
            'total_price' => 100000,
        ]);
        Booking::factory()->confirmed()->create([
            'court_id' => $otherCourt->id,
            'booking_date' => '2026-12-05',
            'total_price' => 900000,
        ]);

        $this->asUser($owner)
            ->getJson("/api/owner/reports/monthly?venue_id={$venue->id}")
            ->assertOk()
            ->assertJsonPath('report.revenue', 100000)
            ->assertJsonCount(1, 'report.per_court');
    }

    public function test_other_owners_bookings_are_excluded(): void
    {
        [$owner] = $this->ownerWithCourt();
        $otherCourt = Court::factory()->create();

        Booking::factory()->confirmed()->create([
            'court_id' => $otherCourt->id,
            'booking_date' => '2026-12-05',
            'total_price' => 999000,
        ]);

        $this->asUser($owner)
            ->getJson('/api/owner/reports/monthly')
            ->assertOk()
            ->assertJsonPath('report.revenue', 0)
            ->assertJsonCount(1, 'report.per_court');
    }

    public function test_venue_of_another_owner_returns_not_found(): void
    {
        [$owner] = $this->ownerWithCourt();
        $venueOfOther = Venue::factory()->create();

        $this->asUser($owner)
            ->getJson("/api/owner/reports/monthly?venue_id={$venueOfOther->id}")
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_invalid_month_is_rejected(): void
    {
        [$owner] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->getJson('/api/owner/reports/monthly?month=13')
            ->assertUnprocessable()
            ->assertJsonPath('errors.month.0', 'Bulan harus antara 1 dan 12.');
    }

    public function test_invalid_year_is_rejected(): void
    {
        [$owner] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->getJson('/api/owner/reports/monthly?year=1999')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['year']);
    }

    public function test_customer_cannot_see_the_report(): void
    {
        $this->asUser(User::factory()->create())
            ->getJson('/api/owner/reports/monthly')
            ->assertForbidden();
    }

    public function test_guest_cannot_see_the_report(): void
    {
        $this->getJson('/api/owner/reports/monthly')->assertUnauthorized();
    }
}