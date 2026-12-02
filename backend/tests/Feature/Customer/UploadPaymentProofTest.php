<?php

namespace Tests\Feature\Customer;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadPaymentProofTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Penyimpanan tiruan: tidak ada berkas sungguhan yang ditulis saat tes.
        Storage::fake('local');
    }

    private function court(): Court
    {
        $venue = Venue::factory()->create();

        return Court::factory()->create(['venue_id' => $venue->id]);
    }

    private function pendingBooking(User $customer, array $overrides = []): Booking
    {
        return Booking::factory()->create(array_merge([
            'user_id' => $customer->id,
            'court_id' => $this->court()->id,
            'total_price' => 300000,
        ], $overrides));
    }

    private function image(): UploadedFile
    {
        return UploadedFile::fake()->image('bukti.jpg', 600, 800);
    }

    public function test_customer_can_upload_a_proof(): void
    {
        $customer = User::factory()->create();
        $booking = $this->pendingBooking($customer);

        $response = $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/payments", ['proof' => $this->image()])
            ->assertCreated()
            ->assertJsonStructure([
                'payment' => ['id', 'booking_id', 'method', 'amount', 'status', 'proof_url', 'created_at'],
            ])
            ->assertJsonPath('payment.status', Payment::STATUS_PENDING)
            ->assertJsonPath('payment.method', Payment::METHOD_TRANSFER)
            ->assertJsonPath('payment.amount', 300000)
            ->assertJsonPath('payment.booking_id', $booking->id);

        $payment = Payment::findOrFail($response->json('payment.id'));

        Storage::disk('local')->assertExists($payment->proof_path);
        $this->assertStringStartsWith("proofs/{$booking->id}/", $payment->proof_path);
    }

    public function test_proof_url_points_to_the_guarded_endpoint(): void
    {
        $customer = User::factory()->create();
        $booking = $this->pendingBooking($customer);

        $response = $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/payments", ['proof' => $this->image()])
            ->assertCreated();

        $id = $response->json('payment.id');

        $this->assertSame(url("/api/payments/{$id}/proof"), $response->json('payment.proof_url'));
    }

    public function test_uploading_again_rejects_the_previous_pending_proof(): void
    {
        $customer = User::factory()->create();
        $booking = $this->pendingBooking($customer);

        $this->asUser($customer);

        $first = $this->postJson("/api/bookings/{$booking->id}/payments", ['proof' => $this->image()])
            ->assertCreated()
            ->json('payment.id');

        $second = $this->postJson("/api/bookings/{$booking->id}/payments", ['proof' => $this->image()])
            ->assertCreated()
            ->json('payment.id');

        $this->assertDatabaseHas('payments', [
            'id' => $first,
            'status' => Payment::STATUS_REJECTED,
            'reject_reason' => 'Diganti bukti baru oleh pelanggan.',
        ]);
        $this->assertDatabaseHas('payments', [
            'id' => $second,
            'status' => Payment::STATUS_PENDING,
        ]);
    }

    public function test_verified_payments_are_not_touched_by_a_new_upload(): void
    {
        $customer = User::factory()->create();
        $booking = $this->pendingBooking($customer);
        $verified = Payment::factory()->verified()->create(['booking_id' => $booking->id]);

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/payments", ['proof' => $this->image()])
            ->assertCreated();

        $this->assertDatabaseHas('payments', [
            'id' => $verified->id,
            'status' => Payment::STATUS_VERIFIED,
        ]);
    }

    public function test_upload_is_rejected_when_the_booking_is_already_confirmed(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->confirmed()->create([
            'user_id' => $customer->id,
            'court_id' => $this->court()->id,
        ]);

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/payments", ['proof' => $this->image()])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Pemesanan ini tidak sedang menunggu pembayaran.');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_upload_is_rejected_when_the_deadline_has_passed(): void
    {
        $customer = User::factory()->create();
        $booking = $this->pendingBooking($customer, ['expires_at' => now()->subMinute()]);

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/payments", ['proof' => $this->image()])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Batas waktu pembayaran sudah lewat.');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_proof_is_required(): void
    {
        $customer = User::factory()->create();
        $booking = $this->pendingBooking($customer);

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/payments", [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.proof.0', 'Bukti transfer wajib diunggah.');
    }

    public function test_non_image_files_are_rejected(): void
    {
        $customer = User::factory()->create();
        $booking = $this->pendingBooking($customer);

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/payments", [
                'proof' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['proof']);

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_large_files_are_rejected(): void
    {
        $customer = User::factory()->create();
        $booking = $this->pendingBooking($customer);

        $this->asUser($customer)
            ->postJson("/api/bookings/{$booking->id}/payments", [
                'proof' => UploadedFile::fake()->image('besar.jpg')->size(5000),
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.proof.0', 'Ukuran bukti transfer maksimal 4 MB.');
    }

    public function test_customer_cannot_upload_to_another_customers_booking(): void
    {
        $booking = $this->pendingBooking(User::factory()->create());

        $this->asUser(User::factory()->create())
            ->postJson("/api/bookings/{$booking->id}/payments", ['proof' => $this->image()])
            ->assertNotFound();

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_owner_cannot_upload_a_proof(): void
    {
        $booking = $this->pendingBooking(User::factory()->create());

        $this->asUser(User::factory()->owner()->create())
            ->postJson("/api/bookings/{$booking->id}/payments", ['proof' => $this->image()])
            ->assertForbidden();
    }

    public function test_guest_cannot_upload_a_proof(): void
    {
        $booking = $this->pendingBooking(User::factory()->create());

        $this->postJson("/api/bookings/{$booking->id}/payments", ['proof' => $this->image()])
            ->assertUnauthorized();
    }
}