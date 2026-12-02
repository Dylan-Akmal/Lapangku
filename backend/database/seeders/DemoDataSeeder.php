<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\CourtClosure;
use App\Models\CourtPriceRule;
use App\Models\Payment;
use App\Models\Review;
use App\Models\SportType;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    private const PASSWORD = 'rahasia123';

    public function run(): void
    {
        $this->call(SportTypeSeeder::class);

        $owner = $this->owner('Budi Santoso', 'owner@lapangku.test', '081234567001');
        $secondOwner = $this->owner('Siti Rahayu', 'owner2@lapangku.test', '081234567002');

        $customers = collect([
            $this->customer('Dylan Akmal', 'dylan@lapangku.test', '081234567101'),
            $this->customer('Rizky Pratama', 'rizky@lapangku.test', '081234567102'),
            $this->customer('Nabila Putri', 'nabila@lapangku.test', '081234567103'),
        ]);

        $garuda = $this->venue($owner, [
            'name' => 'GOR Garuda Sport Center',
            'city' => 'Bandung',
            'address' => 'Jl. Soekarno Hatta No. 10, Bandung',
            'phone' => '022556677',
            'description' => 'Pusat olahraga indoor dengan lapangan futsal dan badminton standar nasional.',
            'open_time' => '08:00',
            'close_time' => '23:00',
            'latitude' => -6.914744,
            'longitude' => 107.60981,
        ]);

        $arena = $this->venue($owner, [
            'name' => 'Arena Champion Futsal',
            'city' => 'Bandung',
            'address' => 'Jl. Dipatiukur No. 45, Bandung',
            'phone' => '022778899',
            'description' => 'Dua lapangan futsal rumput sintetis, parkir luas, kantin 24 jam.',
            'open_time' => '09:00',
            'close_time' => '22:00',
            'latitude' => -6.890521,
            'longitude' => 107.61861,
        ]);

        $surabaya = $this->venue($secondOwner, [
            'name' => 'Sport Hall Surabaya',
            'city' => 'Surabaya',
            'address' => 'Jl. Raya Darmo No. 20, Surabaya',
            'phone' => '031223344',
            'description' => 'Hall badminton dengan empat lapangan karpet vinyl.',
            'open_time' => '08:00',
            'close_time' => '22:00',
            'latitude' => -7.2899,
            'longitude' => 112.7347,
        ]);

        $futsalA = $this->court($garuda, 'futsal', 'Lapangan Futsal A', 'Rumput sintetis', 150000);
        $futsalB = $this->court($garuda, 'futsal', 'Lapangan Futsal B', 'Rumput sintetis', 150000);
        $badminton1 = $this->court($garuda, 'badminton', 'Badminton 1', 'Vinyl', 80000);
        $championA = $this->court($arena, 'futsal', 'Champion A', 'Rumput sintetis', 180000);
        $this->court($arena, 'futsal', 'Champion B', 'Rumput sintetis', 180000);
        $this->court($surabaya, 'badminton', 'Hall 1', 'Vinyl', 75000);
        $this->court($surabaya, 'badminton', 'Hall 2', 'Vinyl', 75000);

        // Harga malam dan akhir pekan lebih tinggi.
        foreach ([$futsalA, $futsalB, $championA] as $court) {
            CourtPriceRule::create([
                'court_id' => $court->id,
                'day_type' => CourtPriceRule::DAY_WEEKDAY,
                'start_time' => '17:00',
                'end_time' => '23:00',
                'price_per_hour' => (int) ($court->base_price_per_hour * 1.5),
            ]);
            CourtPriceRule::create([
                'court_id' => $court->id,
                'day_type' => CourtPriceRule::DAY_WEEKEND,
                'start_time' => '08:00',
                'end_time' => '23:00',
                'price_per_hour' => (int) ($court->base_price_per_hour * 1.7),
            ]);
        }

        // Perawatan lapangan minggu depan.
        CourtClosure::create([
            'court_id' => $badminton1->id,
            'start_at' => now()->addDays(7)->setTime(8, 0),
            'end_at' => now()->addDays(7)->setTime(12, 0),
            'reason' => 'Perawatan lantai dan penggantian net',
        ]);

        $this->pastBookings($futsalA, $customers);
        $this->upcomingBookings([$futsalA, $futsalB, $championA], $customers);
        $this->waitingForReview($futsalB, $customers->first());

        $this->command->info('Data demo siap. Masuk sebagai owner@lapangku.test atau dylan@lapangku.test dengan kata sandi '.self::PASSWORD.'.');
    }

    private function owner(string $name, string $email, string $phone): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'phone' => $phone,
                'password' => Hash::make(self::PASSWORD),
                'role' => User::ROLE_OWNER,
            ]
        );
    }

    private function customer(string $name, string $email, string $phone): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'phone' => $phone,
                'password' => Hash::make(self::PASSWORD),
                'role' => User::ROLE_CUSTOMER,
            ]
        );
    }

    private function venue(User $owner, array $attributes): Venue
    {
        return Venue::updateOrCreate(
            ['slug' => Str::slug($attributes['name'])],
            array_merge($attributes, [
                'owner_id' => $owner->id,
                'cancellation_hours' => 24,
                'payment_bank_name' => 'BCA',
                'payment_account_number' => '1234567890',
                'payment_account_holder' => $owner->name,
                'is_active' => true,
            ])
        );
    }

    private function court(Venue $venue, string $sportSlug, string $name, string $surface, int $price): Court
    {
        $sport = SportType::where('slug', $sportSlug)->firstOrFail();

        return Court::updateOrCreate(
            ['venue_id' => $venue->id, 'name' => $name],
            [
                'sport_type_id' => $sport->id,
                'surface' => $surface,
                'description' => "{$name} di {$venue->name}.",
                'base_price_per_hour' => $price,
                'is_active' => true,
            ]
        );
    }

    /** Pemesanan bulan ini yang sudah selesai, sebagian berulas. */
    private function pastBookings(Court $court, $customers): void
    {
        $days = [12, 9, 6, 4];

        foreach ($days as $index => $daysAgo) {
            $customer = $customers[$index % $customers->count()];
            $start = now()->subDays($daysAgo)->setTime(19, 0);

            $booking = $this->booking($court, $customer, $start, 2, Booking::STATUS_COMPLETED);

            Payment::create([
                'booking_id' => $booking->id,
                'method' => Payment::METHOD_TRANSFER,
                'amount' => $booking->total_price,
                'status' => Payment::STATUS_VERIFIED,
                'proof_path' => null,
                'verified_by' => $court->venue->owner_id,
                'verified_at' => $start->copy()->subDay(),
            ]);

            if ($index < 3) {
                Review::updateOrCreate(
                    ['booking_id' => $booking->id],
                    [
                        'user_id' => $customer->id,
                        'venue_id' => $court->venue_id,
                        'rating' => [5, 4, 5][$index],
                        'comment' => [
                            'Lapangan bersih, lampu terang, pasti main di sini lagi.',
                            'Tempatnya bagus, cuma parkir agak penuh saat malam.',
                            'Pelayanan ramah dan proses booking cepat.',
                        ][$index],
                    ]
                );
            }
        }
    }

    /** Pemesanan mendatang yang sudah dibayar. */
    private function upcomingBookings(array $courts, $customers): void
    {
        $plan = [
            [1, 19, 2],
            [2, 20, 1],
            [3, 17, 2],
            [5, 18, 1],
        ];

        foreach ($plan as $index => [$daysAhead, $hour, $duration]) {
            $court = $courts[$index % count($courts)];
            $customer = $customers[$index % $customers->count()];
            $start = now()->addDays($daysAhead)->setTime($hour, 0);

            $booking = $this->booking($court, $customer, $start, $duration, Booking::STATUS_CONFIRMED);

            Payment::create([
                'booking_id' => $booking->id,
                'method' => Payment::METHOD_TRANSFER,
                'amount' => $booking->total_price,
                'status' => Payment::STATUS_VERIFIED,
                'proof_path' => null,
                'verified_by' => $court->venue->owner_id,
                'verified_at' => now()->subHours(3),
            ]);
        }
    }

    /** Satu pemesanan yang menunggu diperiksa pemilik. */
    private function waitingForReview(Court $court, User $customer): void
    {
        $start = now()->addDays(4)->setTime(20, 0);

        $booking = $this->booking($court, $customer, $start, 1, Booking::STATUS_PENDING_PAYMENT);
        $booking->update(['expires_at' => now()->addMinutes(45)]);

        Payment::create([
            'booking_id' => $booking->id,
            'method' => Payment::METHOD_TRANSFER,
            'amount' => $booking->total_price,
            'status' => Payment::STATUS_PENDING,
            'proof_path' => null,
        ]);
    }

    private function booking(Court $court, User $customer, Carbon $start, int $hours, string $status): Booking
    {
        $prices = app(\App\Services\PriceCalculator::class);

        $booking = Booking::create([
            'code' => 'LPK-'.strtoupper(Str::random(8)),
            'court_id' => $court->id,
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone ?? '-',
            'booking_date' => $start->toDateString(),
            'start_time' => $start->format('H:i'),
            'end_time' => $start->copy()->addHours($hours)->format('H:i'),
            'duration_hours' => $hours,
            'total_price' => $prices->total($court, $start, $hours),
            'status' => $status,
            'source' => Booking::SOURCE_APP,
            'confirmed_at' => $status === Booking::STATUS_PENDING_PAYMENT ? null : $start->copy()->subDay(),
        ]);

        for ($i = 0; $i < $hours; $i++) {
            BookingSlot::create([
                'booking_id' => $booking->id,
                'court_id' => $court->id,
                'slot_start' => $start->copy()->addHours($i),
            ]);
        }

        return $booking;
    }
}