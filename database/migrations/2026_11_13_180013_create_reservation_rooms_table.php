<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reservation_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->restrictOnDelete();
            $table->dateTime('check_in_date')->index();
            $table->dateTime('check_out_date')->index();
            $table->unsignedTinyInteger('guest_count')->default(1);
            
            // Historical Snapshots
            $table->string('room_type_name_snapshot');
            $table->unsignedBigInteger('room_price_snapshot'); // Rupiah integer per malam saat booking
            $table->unsignedBigInteger('meal_allowance_per_person_snapshot')->default(0); // Pagu makan per orang saat booking
            $table->unsignedTinyInteger('max_occupants_snapshot');
            
            // Surcharge snapshot
            $table->unsignedBigInteger('early_checkin_surcharge')->default(0); // 50% tarif kamar jika check-in < 08:00
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'check_in_date', 'check_out_date'], 'room_availability_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservation_rooms');
    }
};
