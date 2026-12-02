<?php

use Illuminate\Support\Facades\Schedule;

// Dijalankan tiap lima menit agar slot yang tidak dibayar cepat kembali tersedia.
Schedule::command('bookings:expire')->everyFiveMinutes();

Schedule::command('bookings:complete')->hourly();