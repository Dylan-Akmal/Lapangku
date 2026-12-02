<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class CompleteBookingsCommand extends Command
{
    protected $signature = 'bookings:complete';

    protected $description = 'Tandai pemesanan terkonfirmasi yang waktunya sudah lewat sebagai selesai';

    public function handle(BookingService $bookings): int
    {
        $count = $bookings->completeFinishedBookings();

        $this->info("{$count} pemesanan ditandai selesai.");

        return self::SUCCESS;
    }
}