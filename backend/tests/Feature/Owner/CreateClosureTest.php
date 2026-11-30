<?php

namespace Tests\Feature\Owner;

use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtClosure;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBookings;
use Tests\TestCase;

class CreateClosureTest extends TestCase
{
    use RefreshDatabase;
    use CreatesBookings;

    /** @return array{0: User, 1: Court} */
    private function ownerWithCourt(): array
    {
        $owner = User::factory()->owner()->create();
        $venue = Venue::factory()->create(['owner_id' => $owner->id]);
        $court = Court::factory()->create(['venue_id' => $venue->id]);

        return [$owner, $court];
    }

    /** Tanggal 10 hari ke depan, dihitung relatif agar tes tidak kedaluwarsa. */
    private function day(): string
    {
        return now()->addDays(10)->format('Y-m-d');
    }

    private function validPayload(array $overrides = []): array
    {
        $day = $this->day();

        return array_merge([
            'start_at' => "{$day} 08:00",
            'end_at' => "{$day} 12:00",
            'reason' => 'Perawatan lantai',
        ], $overrides);
    }

    public function test_owner_can_create_closure(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $day = $this->day();

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/closures", $this->validPayload())
            ->assertCreated()
            ->assertJsonStructure([
                'closure' => ['id', 'court_id', 'start_at', 'end_at', 'reason'],
            ])
            ->assertJsonPath('closure.start_at', "{$day} 08:00")
            ->assertJsonPath('closure.end_at', "{$day} 12:00")
            ->assertJsonPath('closure.reason', 'Perawatan lantai');

        $this->assertDatabaseHas('court_closures', [
            'court_id' => $court->id,
            'reason' => 'Perawatan lantai',
        ]);
    }

    public function test_reason_is_optional(): void
    {
        [$owner, $court] = $this->ownerWithCourt();

        $payload = $this->validPayload();
        unset($payload['reason']);

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/closures", $payload)
            ->assertCreated()
            ->assertJsonPath('closure.reason', null);
    }

    public function test_adjacent_closures_are_allowed(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $day = $this->day();

        CourtClosure::factory()->create([
            'court_id' => $court->id,
            'start_at' => "{$day} 08:00",
            'end_at' => "{$day} 12:00",
        ]);

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/closures", $this->validPayload([
                'start_at' => "{$day} 12:00",
                'end_at' => "{$day} 15:00",
            ]))
            ->assertCreated();
    }

    public function test_overlapping_closures_are_rejected(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $day = $this->day();

        CourtClosure::factory()->create([
            'court_id' => $court->id,
            'start_at' => "{$day} 08:00",
            'end_at' => "{$day} 12:00",
        ]);

        $cases = [
            ['08:00', '12:00'], // sama persis
            ['09:00', '11:00'], // di dalam penutupan lama
            ['06:00', '14:00'], // membungkus penutupan lama
            ['06:00', '09:00'], // menimpa bagian awal
            ['11:00', '14:00'], // menimpa bagian akhir
        ];

        $this->asUser($owner);

        foreach ($cases as [$start, $end]) {
            $this->postJson("/api/owner/courts/{$court->id}/closures", $this->validPayload([
                'start_at' => "{$day} {$start}",
                'end_at' => "{$day} {$end}",
            ]))
                ->assertUnprocessable()
                ->assertJsonPath(
                    'errors.start_at.0',
                    'Rentang waktu bertabrakan dengan penutupan lain pada lapangan ini.'
                );
        }

        $this->assertDatabaseCount('court_closures', 1);
    }

    public function test_same_time_is_allowed_on_another_court(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $otherCourt = Court::factory()->create(['venue_id' => $court->venue_id]);
        $day = $this->day();

        CourtClosure::factory()->create([
            'court_id' => $otherCourt->id,
            'start_at' => "{$day} 08:00",
            'end_at' => "{$day} 12:00",
        ]);

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/closures", $this->validPayload())
            ->assertCreated();
    }

    public function test_times_must_be_whole_hours(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $day = $this->day();

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/closures", $this->validPayload([
                'start_at' => "{$day} 08:30",
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_at']);
    }

    public function test_end_must_be_after_start(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $day = $this->day();

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/closures", $this->validPayload([
                'start_at' => "{$day} 14:00",
                'end_at' => "{$day} 13:00",
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_at']);
    }

    public function test_closure_that_already_ended_is_rejected(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $pastDay = now()->subDays(3)->format('Y-m-d');

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/closures", $this->validPayload([
                'start_at' => "{$pastDay} 08:00",
                'end_at' => "{$pastDay} 12:00",
            ]))
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.end_at.0',
                'Waktu selesai harus lebih besar dari waktu mulai dan belum lewat.'
            );
    }

    public function test_date_format_is_validated(): void
    {
        [$owner, $court] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/closures", $this->validPayload([
                'start_at' => '10-12-2026',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_at']);
    }

    public function test_required_fields_are_validated(): void
    {
        [$owner, $court] = $this->ownerWithCourt();

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/closures", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_at', 'end_at']);
    }

    public function test_closure_is_blocked_by_a_confirmed_booking(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $day = $this->day();
        $booking = $this->createBookingAt($court, "{$day} 09:00");

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/closures", $this->validPayload())
            ->assertStatus(409)
            ->assertJsonStructure(['message', 'bookings'])
            ->assertJsonPath('bookings', [$booking->code]);

        $this->assertDatabaseCount('court_closures', 0);
    }

    public function test_closure_is_blocked_by_a_pending_payment_booking(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $day = $this->day();
        $this->createBookingAt($court, "{$day} 10:00", 1, Booking::STATUS_PENDING_PAYMENT);

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/closures", $this->validPayload())
            ->assertStatus(409);
    }

    public function test_cancelled_expired_and_completed_bookings_do_not_block(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $day = $this->day();

        $this->createBookingAt($court, "{$day} 08:00", 1, Booking::STATUS_CANCELLED);
        $this->createBookingAt($court, "{$day} 09:00", 1, Booking::STATUS_EXPIRED);
        $this->createBookingAt($court, "{$day} 10:00", 1, Booking::STATUS_COMPLETED);

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/closures", $this->validPayload())
            ->assertCreated();
    }

    public function test_bookings_just_outside_the_range_do_not_block(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $day = $this->day();

        // Slot 07:00 selesai tepat saat penutupan mulai; slot 12:00 mulai tepat saat penutupan selesai.
        $this->createBookingAt($court, "{$day} 07:00");
        $this->createBookingAt($court, "{$day} 12:00");

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/closures", $this->validPayload())
            ->assertCreated();
    }

    public function test_booking_on_another_court_does_not_block(): void
    {
        [$owner, $court] = $this->ownerWithCourt();
        $otherCourt = Court::factory()->create(['venue_id' => $court->venue_id]);
        $day = $this->day();

        $this->createBookingAt($otherCourt, "{$day} 09:00");

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$court->id}/closures", $this->validPayload())
            ->assertCreated();
    }

    public function test_owner_cannot_create_closure_on_court_of_another_owner(): void
    {
        [$owner] = $this->ownerWithCourt();
        $courtOfOther = Court::factory()->create();

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$courtOfOther->id}/closures", $this->validPayload())
            ->assertNotFound();

        $this->assertDatabaseCount('court_closures', 0);
    }

    public function test_other_owner_gets_not_found_even_with_invalid_data(): void
    {
        [$owner] = $this->ownerWithCourt();
        $courtOfOther = Court::factory()->create();

        $this->asUser($owner)
            ->postJson("/api/owner/courts/{$courtOfOther->id}/closures", [])
            ->assertNotFound();
    }

    public function test_customer_cannot_create_closure(): void
    {
        $customer = User::factory()->create();
        $court = Court::factory()->create();

        $this->asUser($customer)
            ->postJson("/api/owner/courts/{$court->id}/closures", $this->validPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('court_closures', 0);
    }

    public function test_guest_cannot_create_closure(): void
    {
        $court = Court::factory()->create();

        $this->postJson("/api/owner/courts/{$court->id}/closures", $this->validPayload())
            ->assertUnauthorized();
    }
}