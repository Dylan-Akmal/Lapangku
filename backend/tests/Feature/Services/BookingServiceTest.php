<?php

namespace Tests\Feature\Services;

use App\Exceptions\BookingConflictException;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\CourtClosure;
use App\Models\CourtPriceRule;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBookings;
use Tests\TestCase;

class BookingServiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesBookings;

    private BookingService $bookings;

    /** Hari uji: Kamis 10 Desember 2026 (hari kerja). */
    private const DAY = '2026-12-10';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-01 10:30:00');

        $this->bookings = app(BookingService::class);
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

    private function customer(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['phone' => '081234567890'], $attributes));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'booking_date' => self::DAY,
            'start_time' => '18:00',
            'duration_hours' => 2,
            'notes' => null,
        ], $overrides);
    }

    public function test_booking_is_created_with_pending_status_and_code(): void
    {
        $court = $this->court();
        $customer = $this->customer(['name' => 'Pelanggan Uji']);

        $booking = $this->bookings->create($court, $customer, $this->payload());

        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $booking->status);
        $this->assertSame(Booking::SOURCE_APP, $booking->source);
        $this->assertStringStartsWith('LPK-', $booking->code);
        $this->assertSame($customer->id, $booking->user_id);
        $this->assertSame('Pelanggan Uji', $booking->customer_name);
        $this->assertSame('081234567890', $booking->customer_phone);
        $this->assertSame('18:00', substr((string) $booking->start_time, 0, 5));
        $this->assertSame('20:00', substr((string) $booking->end_time, 0, 5));
        $this->assertSame(2, $booking->duration_hours);
    }

    public function test_payment_deadline_is_sixty_minutes_from_now(): void
    {
        $booking = $this->bookings->create($this->court(), $this->customer(), $this->payload());

        $this->assertSame(
            now()->addMinutes(60)->format('Y-m-d H:i'),
            $booking->expires_at->format('Y-m-d H:i')
        );
    }

    public function test_total_price_uses_base_price_when_there_are_no_rules(): void
    {
        $booking = $this->bookings->create($this->court(), $this->customer(), $this->payload());

        $this->assertSame(300000, $booking->total_price);
    }

    public function test_total_price_follows_price_rules(): void
    {
        $court = $this->court();
        CourtPriceRule::factory()->create([
            'court_id' => $court->id,
            'start_time' => '17:00',
            'end_time' => '22:00',
            'price_per_hour' => 225000,
        ]);

        $booking = $this->bookings->create($court, $this->customer(), $this->payload());

        $this->assertSame(450000, $booking->total_price);
    }

    public function test_price_is_not_taken_from_the_request(): void
    {
        $booking = $this->bookings->create(
            $this->court(),
            $this->customer(),
            $this->payload(['total_price' => 1000])
        );

        $this->assertSame(300000, $booking->total_price);
    }

    public function test_one_slot_row_is_created_per_hour(): void
    {
        $court = $this->court();

        $booking = $this->bookings->create($court, $this->customer(), $this->payload());

        $this->assertSame(2, $booking->slots()->count());
        $this->assertDatabaseHas('booking_slots', [
            'booking_id' => $booking->id,
            'court_id' => $court->id,
            'slot_start' => self::DAY.' 18:00:00',
        ]);
        $this->assertDatabaseHas('booking_slots', [
            'booking_id' => $booking->id,
            'slot_start' => self::DAY.' 19:00:00',
        ]);
    }

    public function test_notes_are_saved(): void
    {
        $booking = $this->bookings->create(
            $this->court(),
            $this->customer(),
            $this->payload(['notes' => 'Main rutin kantor'])
        );

        $this->assertSame('Main rutin kantor', $booking->notes);
    }

    public function test_customer_without_phone_gets_a_placeholder(): void
    {
        $booking = $this->bookings->create(
            $this->court(),
            $this->customer(['phone' => null]),
            $this->payload()
        );

        $this->assertSame('-', $booking->customer_phone);
    }

    public function test_booking_is_rejected_when_slots_are_taken(): void
    {
        $court = $this->court();
        $this->createBookingAt($court, self::DAY.' 19:00');

        $this->expectException(BookingConflictException::class);
        $this->expectExceptionMessage('Sebagian jam yang dipilih sudah dipesan orang lain.');

        $this->bookings->create($court, $this->customer(), $this->payload());
    }

    public function test_nothing_is_saved_when_the_booking_fails(): void
    {
        $court = $this->court();
        $this->createBookingAt($court, self::DAY.' 19:00');

        $bookingsBefore = Booking::count();
        $slotsBefore = BookingSlot::count();

        try {
            $this->bookings->create($court, $this->customer(), $this->payload());
        } catch (BookingConflictException) {
            // diabaikan: yang diuji adalah tidak ada data yang tersisa
        }

        $this->assertSame($bookingsBefore, Booking::count());
        $this->assertSame($slotsBefore, BookingSlot::count());
    }

    public function test_booking_is_rejected_when_the_court_is_closed(): void
    {
        $court = $this->court();
        CourtClosure::factory()->create([
            'court_id' => $court->id,
            'start_at' => self::DAY.' 17:00',
            'end_at' => self::DAY.' 19:00',
        ]);

        $this->expectException(BookingConflictException::class);
        $this->expectExceptionMessage('Lapangan ditutup pada jam yang dipilih.');

        $this->bookings->create($court, $this->customer(), $this->payload());
    }

    public function test_booking_is_rejected_before_opening_time(): void
    {
        $court = $this->court(['open_time' => '09:00']);

        $this->expectException(BookingConflictException::class);

        $this->bookings->create($court, $this->customer(), $this->payload(['start_time' => '08:00']));
    }

    public function test_booking_is_rejected_after_closing_time(): void
    {
        $court = $this->court(['close_time' => '22:00']);

        $this->expectException(BookingConflictException::class);

        $this->bookings->create($court, $this->customer(), $this->payload([
            'start_time' => '21:00',
            'duration_hours' => 2,
        ]));
    }

    public function test_booking_ending_exactly_at_closing_time_is_allowed(): void
    {
        $court = $this->court(['close_time' => '22:00']);

        $booking = $this->bookings->create($court, $this->customer(), $this->payload([
            'start_time' => '20:00',
            'duration_hours' => 2,
        ]));

        $this->assertSame('22:00', substr((string) $booking->end_time, 0, 5));
    }

    public function test_booking_is_rejected_for_an_inactive_court(): void
    {
        $court = $this->court([], ['is_active' => false]);

        $this->expectException(BookingConflictException::class);
        $this->expectExceptionMessage('Lapangan ini sedang tidak menerima pemesanan.');

        $this->bookings->create($court, $this->customer(), $this->payload());
    }

    public function test_booking_is_rejected_for_an_inactive_venue(): void
    {
        $court = $this->court(['is_active' => false]);

        $this->expectException(BookingConflictException::class);

        $this->bookings->create($court, $this->customer(), $this->payload());
    }

    public function test_adjacent_bookings_are_allowed(): void
    {
        $court = $this->court();
        $this->createBookingAt($court, self::DAY.' 16:00', 2);

        $booking = $this->bookings->create($court, $this->customer(), $this->payload());

        $this->assertSame(Booking::STATUS_PENDING_PAYMENT, $booking->status);
    }

    public function test_bookings_on_another_court_do_not_block(): void
    {
        $court = $this->court();
        $otherCourt = Court::factory()->create(['venue_id' => $court->venue_id]);
        $this->createBookingAt($otherCourt, self::DAY.' 18:00', 2);

        $booking = $this->bookings->create($court, $this->customer(), $this->payload());

        $this->assertSame(2, $booking->slots()->count());
    }

    public function test_each_booking_gets_a_unique_code(): void
    {
        $court = $this->court();
        $customer = $this->customer();

        $first = $this->bookings->create($court, $customer, $this->payload(['start_time' => '14:00', 'duration_hours' => 1]));
        $second = $this->bookings->create($court, $customer, $this->payload(['start_time' => '16:00', 'duration_hours' => 1]));

        $this->assertNotSame($first->code, $second->code);
    }

    public function test_unique_index_blocks_a_duplicate_slot(): void
    {
        $court = $this->court();
        $booking = $this->bookings->create($court, $this->customer(), $this->payload());

        // Penjaga di tingkat database, bukan di kode: slot yang sama tidak boleh dua kali.
        $this->expectException(QueryException::class);

        BookingSlot::create([
            'booking_id' => $booking->id,
            'court_id' => $court->id,
            'slot_start' => self::DAY.' 18:00:00',
        ]);
    }
}