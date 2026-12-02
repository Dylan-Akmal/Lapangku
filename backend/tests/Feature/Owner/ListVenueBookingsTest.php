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

class ListVenueBookingsTest extends TestCase
{
    use RefreshDatabase;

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

    /** @return array{0: User, 1: Venue, 2: Court} */
    private function ownerWithCourt(): array
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);

        return [$owner, $venue, $court];
    }

    public function test_owner_sees_bookings_of_own_courts(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        $own = Booking::factory()->create(['court_id' => $court->id]);
        Booking::factory()->create(['court_id' => Court::factory()->create()->id]);

        $this->asUser($owner)
            ->getJson('/api/owner/bookings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id)
            ->assertJsonStructure([
                'data' => ['*' => [
                    'id', 'code', 'status', 'booking_date', 'start_time', 'total_price',
                    'customer_name', 'customer_phone',
                    'court' => ['id', 'name', 'venue' => ['id', 'name']],
                    'payments',
                ]],
                'links',
                'meta',
            ]);
    }

    public function test_bookings_are_ordered_by_date_and_time(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        $later = Booking::factory()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-20',
            'start_time' => '10:00',
        ]);
        $earlier = Booking::factory()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-10',
            'start_time' => '18:00',
        ]);

        $this->asUser($owner)
            ->getJson('/api/owner/bookings')
            ->assertOk()
            ->assertJsonPath('data.0.id', $earlier->id)
            ->assertJsonPath('data.1.id', $later->id);
    }

    public function test_list_can_be_filtered_by_venue_court_date_and_status(): void
    {
        [$owner, $venue, $court] = $this->ownerWithCourt();
        $otherCourt = Court::factory()->create(['venue_id' => $venue->id]);
        $otherVenue = Venue::factory()->create(['owner_id' => $owner->id]);
        $courtOfOtherVenue = Court::factory()->create(['venue_id' => $otherVenue->id]);

        $target = Booking::factory()->create([
            'court_id' => $court->id,
            'booking_date' => '2026-12-10',
        ]);
        Booking::factory()->create(['court_id' => $otherCourt->id, 'booking_date' => '2026-12-10']);
        Booking::factory()->create(['court_id' => $courtOfOtherVenue->id]);
        Booking::factory()->confirmed()->create(['court_id' => $court->id]);

        $this->asUser($owner);

        $this->getJson("/api/owner/bookings?venue_id={$venue->id}")
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson("/api/owner/bookings?court_id={$court->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/owner/bookings?date=2026-12-10')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/owner/bookings?court_id={$court->id}&date=2026-12-10")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $target->id);

        $this->getJson('/api/owner/bookings?status=confirmed')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_needs_review_shows_only_bookings_with_a_pending_proof(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();

        $waiting = Booking::factory()->create(['court_id' => $court->id]);
        Payment::factory()->create(['booking_id' => $waiting->id]);

        $reviewed = Booking::factory()->create(['court_id' => $court->id]);
        Payment::factory()->rejected()->create(['booking_id' => $reviewed->id]);

        Booking::factory()->create(['court_id' => $court->id]);

        $this->asUser($owner)
            ->getJson('/api/owner/bookings?needs_review=true')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $waiting->id);
    }

    public function test_unknown_status_is_rejected(): void
    {
        [$owner] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->getJson('/api/owner/bookings?status=lunas')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_bad_date_format_is_rejected(): void
    {
        [$owner] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->getJson('/api/owner/bookings?date=10-12-2026')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date']);
    }

    public function test_list_is_paginated_by_fifteen(): void
    {
        [$owner, , $court] = $this->ownerWithCourt();
        Booking::factory()->count(17)->create(['court_id' => $court->id]);

        $this->asUser($owner);

        $this->getJson('/api/owner/bookings')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 17);

        $this->getJson('/api/owner/bookings?page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_customer_cannot_list_venue_bookings(): void
    {
        $this->asUser(User::factory()->create())
            ->getJson('/api/owner/bookings')
            ->assertForbidden();
    }

    public function test_guest_cannot_list_venue_bookings(): void
    {
        $this->getJson('/api/owner/bookings')->assertUnauthorized();
    }
}