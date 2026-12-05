<?php

namespace Tests\Feature\Customer;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Review;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: Venue, 2: Booking} */
    private function completedBooking(string $status = Booking::STATUS_COMPLETED): array
    {
        $customer = User::factory()->create();
        $venue = Venue::factory()->create();
        $court = Court::factory()->create(['venue_id' => $venue->id]);

        $booking = Booking::factory()->create([
            'court_id' => $court->id,
            'user_id' => $customer->id,
            'status' => $status,
        ]);

        return [$customer, $venue, $booking];
    }

    public function test_customer_can_review_a_completed_booking(): void
    {
        [$customer, $venue, $booking] = $this->completedBooking();

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/review", [
                'rating' => 5,
                'comment' => 'Lapangan bersih dan pelayanan ramah.',
            ])
            ->assertCreated()
            ->assertJsonPath('message', 'Terima kasih, ulasan Anda sudah tersimpan.')
            ->assertJsonPath('review.rating', 5)
            ->assertJsonPath('review.comment', 'Lapangan bersih dan pelayanan ramah.')
            ->assertJsonPath('review.user_name', $customer->name);

        $this->assertDatabaseHas('reviews', [
            'booking_id' => $booking->id,
            'user_id' => $customer->id,
            'venue_id' => $venue->id,
            'rating' => 5,
        ]);
    }

    public function test_venue_is_taken_from_the_booking_not_the_request(): void
    {
        [$customer, $venue, $booking] = $this->completedBooking();
        $otherVenue = Venue::factory()->create();

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/review", [
                'rating' => 1,
                'venue_id' => $otherVenue->id,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('reviews', [
            'booking_id' => $booking->id,
            'venue_id' => $venue->id,
        ]);
        $this->assertDatabaseMissing('reviews', ['venue_id' => $otherVenue->id]);
    }

    public function test_comment_is_optional(): void
    {
        [$customer, , $booking] = $this->completedBooking();

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/review", ['rating' => 4])
            ->assertCreated()
            ->assertJsonPath('review.comment', null);
    }

    public function test_review_shows_up_in_the_public_venue_rating(): void
    {
        [$customer, $venue, $booking] = $this->completedBooking();
        Court::factory()->create(['venue_id' => $venue->id]);

        $this->getJson("/api/venues/{$venue->id}")
            ->assertOk()
            ->assertJsonPath('venue.rating_avg', null)
            ->assertJsonPath('venue.reviews_count', 0);

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/review", ['rating' => 4])
            ->assertCreated();

        $this->getJson("/api/venues/{$venue->id}")
            ->assertOk()
            ->assertJsonPath('venue.rating_avg', 4)
            ->assertJsonPath('venue.reviews_count', 1);
    }

    public function test_booking_that_is_not_completed_cannot_be_reviewed(): void
    {
        foreach ([
            Booking::STATUS_PENDING_PAYMENT,
            Booking::STATUS_CONFIRMED,
            Booking::STATUS_CANCELLED,
            Booking::STATUS_EXPIRED,
        ] as $status) {
            [$customer, , $booking] = $this->completedBooking($status);

            $this->asUser($customer)
                ->postJson("/api/bookings/{$booking->id}/review", ['rating' => 5])
                ->assertStatus(409)
                ->assertJsonPath('message', 'Ulasan hanya dapat ditulis setelah pemesanan selesai.');
        }

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_a_booking_cannot_be_reviewed_twice(): void
    {
        [$customer, , $booking] = $this->completedBooking();

        $this->asUser($customer);

        $this->postJson("/api/bookings/{$booking->id}/review", ['rating' => 5])->assertCreated();
        $this->postJson("/api/bookings/{$booking->id}/review", ['rating' => 3])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Pemesanan ini sudah pernah diulas.');

        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_rating_is_required(): void
    {
        [$customer, , $booking] = $this->completedBooking();

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/review", [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.rating.0', 'Rating wajib diisi.');
    }

    public function test_rating_must_be_between_one_and_five(): void
    {
        [$customer, , $booking] = $this->completedBooking();

        $this->asUser($customer);

        $this->postJson("/api/bookings/{$booking->id}/review", ['rating' => 0])
            ->assertUnprocessable()
            ->assertJsonPath('errors.rating.0', 'Rating minimal 1 bintang.');

        $this->postJson("/api/bookings/{$booking->id}/review", ['rating' => 6])
            ->assertUnprocessable()
            ->assertJsonPath('errors.rating.0', 'Rating maksimal 5 bintang.');
    }

    public function test_comment_is_limited_to_five_hundred_characters(): void
    {
        [$customer, , $booking] = $this->completedBooking();

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/review", [
                'rating' => 5,
                'comment' => str_repeat('a', 501),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['comment']);
    }

    public function test_customer_cannot_review_another_customers_booking(): void
    {
        [, , $booking] = $this->completedBooking();

        $this->asUser(User::factory()->create())
            ->postJson("/api/bookings/{$booking->id}/review", ['rating' => 5])
            ->assertNotFound();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_owner_cannot_review(): void
    {
        [, , $booking] = $this->completedBooking();

        $this->asUser(User::factory()->owner()->create())
            ->postJson("/api/bookings/{$booking->id}/review", ['rating' => 5])
            ->assertForbidden();
    }

    public function test_guest_cannot_review(): void
    {
        [, , $booking] = $this->completedBooking();

        $this->postJson("/api/bookings/{$booking->id}/review", ['rating' => 5])
            ->assertUnauthorized();
    }

    public function test_customer_can_read_the_review_of_own_booking(): void
    {
        [$customer, $venue, $booking] = $this->completedBooking();

        $review = Review::factory()->create([
            'booking_id' => $booking->id,
            'user_id' => $customer->id,
            'venue_id' => $venue->id,
            'rating' => 4,
            'comment' => 'Parkir luas.',
        ]);

        $this->asUser($customer)
            ->getJson("/api/bookings/{$booking->id}/review")
            ->assertOk()
            ->assertJsonPath('review.id', $review->id)
            ->assertJsonPath('review.rating', 4)
            ->assertJsonPath('review.comment', 'Parkir luas.');
    }

    public function test_booking_without_a_review_returns_not_found(): void
    {
        [$customer, , $booking] = $this->completedBooking();

        $this->asUser($customer)
            ->getJson("/api/bookings/{$booking->id}/review")
            ->assertNotFound();
    }

    public function test_customer_can_update_own_review(): void
    {
        [$customer, $venue, $booking] = $this->completedBooking();

        $review = Review::factory()->create([
            'booking_id' => $booking->id,
            'user_id' => $customer->id,
            'venue_id' => $venue->id,
            'rating' => 2,
        ]);

        $this->asUser($customer)
            ->putJson("/api/reviews/{$review->id}", [
                'rating' => 5,
                'comment' => 'Ternyata jauh lebih baik dari dugaan saya.',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Ulasan berhasil diperbarui.')
            ->assertJsonPath('review.rating', 5);

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 5,
            'comment' => 'Ternyata jauh lebih baik dari dugaan saya.',
        ]);
    }

    public function test_customer_cannot_update_someone_elses_review(): void
    {
        [$customer, $venue, $booking] = $this->completedBooking();

        $review = Review::factory()->create([
            'booking_id' => $booking->id,
            'user_id' => $customer->id,
            'venue_id' => $venue->id,
            'rating' => 2,
        ]);

        $this->asUser(User::factory()->create())
            ->putJson("/api/reviews/{$review->id}", ['rating' => 5])
            ->assertNotFound();

        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'rating' => 2]);
    }

    public function test_customer_can_delete_own_review(): void
    {
        [$customer, $venue, $booking] = $this->completedBooking();
        Court::factory()->create(['venue_id' => $venue->id]);

        $review = Review::factory()->create([
            'booking_id' => $booking->id,
            'user_id' => $customer->id,
            'venue_id' => $venue->id,
            'rating' => 5,
        ]);

        $this->asUser($customer)
            ->deleteJson("/api/reviews/{$review->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Ulasan berhasil dihapus.');

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);

        // Rating tempat ikut hilang begitu ulasannya dihapus.
        $this->getJson("/api/venues/{$venue->id}")
            ->assertOk()
            ->assertJsonPath('venue.rating_avg', null);
    }

    public function test_customer_cannot_delete_someone_elses_review(): void
    {
        [$customer, $venue, $booking] = $this->completedBooking();

        $review = Review::factory()->create([
            'booking_id' => $booking->id,
            'user_id' => $customer->id,
            'venue_id' => $venue->id,
        ]);

        $this->asUser(User::factory()->create())
            ->deleteJson("/api/reviews/{$review->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('reviews', ['id' => $review->id]);
    }

    public function test_unknown_review_returns_not_found(): void
    {
        [$customer] = $this->completedBooking();

        $this->asUser($customer);

        $this->putJson('/api/reviews/999999', ['rating' => 5])->assertNotFound();
        $this->deleteJson('/api/reviews/999999')->assertNotFound();
    }

    public function test_after_deleting_the_booking_can_be_reviewed_again(): void
    {
        [$customer, , $booking] = $this->completedBooking();

        $this->asUser($customer);

        $created = $this->postJson("/api/bookings/{$booking->id}/review", ['rating' => 2])
            ->assertCreated();

        $this->deleteJson("/api/reviews/{$created->json('review.id')}")->assertOk();

        $this->postJson("/api/bookings/{$booking->id}/review", ['rating' => 5])
            ->assertCreated();
    }
}