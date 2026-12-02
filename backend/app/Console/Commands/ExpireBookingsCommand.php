<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpireBookingsCommand extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Tandai pemesanan yang melewati batas pembayaran sebagai kedaluwarsa dan lepaskan slotnya';

    public function handle(BookingService $bookings): int
    {
        $count = $bookings->expireOverduePayments();

        $this->info("{$count} pemesanan ditandai kedaluwarsa.");

        return self::SUCCESS;
    }
}