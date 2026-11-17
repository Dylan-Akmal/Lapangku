<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('court_id')->constrained()->cascadeOnDelete();
            $table->dateTime('slot_start');

            // Penjaga anti pemesanan ganda: satu slot hanya boleh dimiliki satu pemesanan aktif.
            $table->unique(['court_id', 'slot_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_slots');
    }
};