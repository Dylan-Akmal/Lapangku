<?php

namespace Tests\Feature\Owner;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerSummaryTest extends TestCase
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

    /** @return array{0: User, 1: Venue, 2: Court} */
    private function ownerWithCourt(): array
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);

        return [$owner, $venue, $court];
    }

    public function test_summary_counts_todays_bookings(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        Booking::factory()->confirmed()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-10',
        ]);
        Booking::factory()->completed()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-10',
        ]);
        Booking::factory()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-11',
        ]);

        $this->asUser($owner)
            ->getJson('/api/owner/summary')
            ->assertOk()
            ->assertJsonPath('summary.bookings_today', 2);
    }

    public function test_pending_bookings_today_are_not_counted(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        Booking::factory()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-10',
        ]);

        $this->asUser($owner)
            ->getJson('/api/owner/summary')
            ->assertOk()
            ->assertJsonPath('summary.bookings_today', 0);
    }

    public function test_pending_payment_proofs_are_counted(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        $booking = Booking::factory()->create(['court_id' => $court->id]);
        Payment::factory()->create(['booking_id' => $booking->id]);
        Payment::factory()->rejected()->create(['booking_id' => $booking->id]);
        Payment::factory()->verified()->create(['booking_id' => $booking->id]);

        $this->asUser($owner)
            ->getJson('/api/owner/summary')
            ->assertOk()
            ->assertJsonPath('summary.pending_reviews', 1);
    }

    public function test_revenue_this_month_counts_only_earning_statuses(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        Booking::factory()->confirmed()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-05',
            'total_price' => 200000,
        ]);
        Booking::factory()->completed()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-20',
            'total_price' => 150000,
        ]);
        Booking::factory()->cancelled()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-07',
            'total_price' => 999000,
        ]);
        Booking::factory()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-08',
            'total_price' => 888000,
        ]);

        $this->asUser($owner)
            ->getJson('/api/owner/summary')
            ->assertOk()
            ->assertJsonPath('summary.revenue_this_month', 350000);
    }

    public function test_revenue_excludes_other_months(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        Booking::factory()->completed()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-11-30',
            'total_price' => 500000,
        ]);
        Booking::factory()->confirmed()->create([
            'court_id' => $court->id,
            'booking_date' => '2027-01-01',
            'total_price' => 500000,
        ]);

        $this->asUser($owner)
            ->getJson('/api/owner/summary')
            ->assertOk()
            ->assertJsonPath('summary.revenue_this_month', 0);
    }

    public function test_other_owners_data_is_not_counted(): void
    {
        [$owner] = $this->ownerWithCourt();
        $otherCourt = Court::factory()->create();

        Booking::factory()->confirmed()->create([
            'court_id' => $otherCourt->id,
            'booking_date' => '2026-12-10',
            'total_price' => 777000,
        ]);

        $this->asUser($owner)
            ->getJson('/api/owner/summary')
            ->assertOk()
            ->assertJsonPath('summary.bookings_today', 0)
            ->assertJsonPath('summary.revenue_this_month', 0);
    }

    public function test_venue_and_court_counts_are_included(): void
    {
        [$owner, $venue] = $this->ownerWithCourt();
        Court::factory()->count(2)->create(['venue_id' => $venue->id]);
        Venue::factory()->create(['owner_id' => $owner->id]);

        $this->asUser($owner)
            ->getJson('/api/owner/summary')
            ->assertOk()
            ->assertJsonPath('summary.venues_count', 2)
            ->assertJsonPath('summary.courts_count', 3);
    }

    public function test_upcoming_lists_the_next_five_bookings_in_order(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        Booking::factory()->confirmed()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-05',
            'start_time' => '10:00',
        ]);
        $soon = Booking::factory()->confirmed()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-11',
            'start_time' => '08:00',
        ]);
        Booking::factory()->confirmed()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-11',
            'start_time' => '20:00',
        ]);
        Booking::factory()->confirmed()->count(5)->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-25',
        ]);

        $this->asUser($owner)
            ->getJson('/api/owner/summary')
            ->assertOk()
            ->assertJsonCount(5, 'upcoming')
            ->assertJsonPath('upcoming.0.id', $soon->id)
            ->assertJsonStructure([
                'upcoming' => ['*' => ['id', 'code', 'status', 'booking_date', 'start_time', 'court']],
            ]);
    }

    public function test_summary_is_empty_for_a_new_owner(): void
    {
        $this->asUser(User::factory()->owner()->create())
            ->getJson('/api/owner/summary')
            ->assertOk()
            ->assertJsonPath('summary.bookings_today', 0)
            ->assertJsonPath('summary.revenue_this_month', 0)
            ->assertJsonPath('summary.venues_count', 0)
            ->assertJsonCount(0, 'upcoming');
    }

    public function test_customer_cannot_see_the_summary(): void
    {
        $this->asUser(User::factory()->create())
            ->getJson('/api/owner/summary')
            ->assertForbidden();
    }

    public function test_guest_cannot_see_the_summary(): void
    {
        $this->getJson('/api/owner/summary')->assertUnauthorized();
    }
}