<?php

namespace App\Services;

use App\Exceptions\BookingConflictException;
use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtClosure;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingService
{
    public const MAX_HOURS = 4;
    public const PAYMENT_WINDOW_MINUTES = 60;
    public const MAX_DAYS_AHEAD = 30;

    public function __construct(private readonly PriceCalculator $prices)
    {
    }

    /**
     * Buat pemesanan beserta kunci slotnya dalam satu transaksi.
     *
     * @param  array{booking_date: string, start_time: string, duration_hours: int, notes?: string|null}  $data
     *
     * @throws BookingConflictException bila slot tidak dapat dipesan
     */
    public function create(Court $court, User $customer, array $data): Booking
    {
        $start = Carbon::parse($data['booking_date'].' '.$data['start_time']);
        $hours = (int) $data['duration_hours'];

        return DB::transaction(function () use ($court, $customer, $data, $start, $hours) {
            // Kunci baris lapangan agar pemeriksaan di bawah tidak berebut dengan permintaan lain.
            Court::query()->whereKey($court->id)->lockForUpdate()->firstOrFail();
            $court->refresh()->load('venue');

            $this->assertCourtIsBookable($court);
            $this->assertWithinOpeningHours($court, $start, $hours);
            $this->assertNotClosed($court, $start, $hours);
            $this->assertSlotsAreFree($court, $start, $hours);

            $booking = Booking::create([
                'code' => $this->uniqueCode(),
                'court_id' => $court->id,
                'user_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone ?? '-',
                'booking_date' => $start->toDateString(),
                'start_time' => $start->format('H:i'),
                'end_time' => $start->copy()->addHours($hours)->format('H:i'),
                'duration_hours' => $hours,
                'total_price' => $this->prices->total($court, $start, $hours),
                'status' => Booking::STATUS_PENDING_PAYMENT,
                'source' => Booking::SOURCE_APP,
                'notes' => $data['notes'] ?? null,
                'expires_at' => now()->addMinutes(self::PAYMENT_WINDOW_MINUTES),
            ]);

            $this->lockSlots($booking, $court, $start, $hours);

            return $booking->refresh();
        });
    }

    private function assertCourtIsBookable(Court $court): void
    {
        $venue = $court->venue;

        if (! $court->is_active || ! $venue || ! $venue->is_active) {
            throw new BookingConflictException('Lapangan ini sedang tidak menerima pemesanan.');
        }
    }

    private function assertWithinOpeningHours(Court $court, Carbon $start, int $hours): void
    {
        $venue = $court->venue;
        $date = $start->toDateString();

        $open = Carbon::parse($date.' '.$venue->open_time);
        $close = Carbon::parse($date.' '.$venue->close_time);
        $end = $start->copy()->addHours($hours);

        if ($start->lt($open) || $end->gt($close)) {
            throw new BookingConflictException(
                'Jam yang dipilih di luar jam buka tempat ('
                .substr((string) $venue->open_time, 0, 5).' sampai '
                .substr((string) $venue->close_time, 0, 5).').'
            );
        }
    }

    private function assertNotClosed(Court $court, Carbon $start, int $hours): void
    {
        $end = $start->copy()->addHours($hours);

        $closed = CourtClosure::query()
            ->where('court_id', $court->id)
            ->where('start_at', '<', $end)
            ->where('end_at', '>', $start)
            ->exists();

        if ($closed) {
            throw new BookingConflictException('Lapangan ditutup pada jam yang dipilih.');
        }
    }

    private function assertSlotsAreFree(Court $court, Carbon $start, int $hours): void
    {
        $end = $start->copy()->addHours($hours);

        $taken = $court->slots()
            ->where('slot_start', '>=', $start)
            ->where('slot_start', '<', $end)
            ->exists();

        if ($taken) {
            throw new BookingConflictException('Sebagian jam yang dipilih sudah dipesan orang lain.');
        }
    }

    private function lockSlots(Booking $booking, Court $court, Carbon $start, int $hours): void
    {
        for ($i = 0; $i < $hours; $i++) {
            try {
                $booking->slots()->create([
                    'court_id' => $court->id,
                    'slot_start' => $start->copy()->addHours($i),
                ]);
            } catch (UniqueConstraintViolationException|QueryException $e) {
                // Penjaga terakhir: dua permintaan bersamaan merebut slot yang sama.
                throw new BookingConflictException(
                    'Sebagian jam yang dipilih baru saja dipesan orang lain.'
                );
            }
        }
    }

    private function uniqueCode(): string
    {
        do {
            $code = 'LPK-'.strtoupper(Str::random(8));
        } while (Booking::where('code', $code)->exists());

        return $code;
    }
}