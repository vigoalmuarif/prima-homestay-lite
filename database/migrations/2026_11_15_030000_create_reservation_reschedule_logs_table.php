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
        Schema::create('reservation_reschedule_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
            $table->dateTime('old_check_in_date');
            $table->dateTime('old_check_out_date');
            $table->dateTime('new_check_in_date');
            $table->dateTime('new_check_out_date');
            $table->json('old_rooms_summary')->nullable();
            $table->json('new_rooms_summary')->nullable();
            $table->json('old_vehicle_summary')->nullable();
            $table->json('new_vehicle_summary')->nullable();
            $table->text('reason');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservation_reschedule_logs');
    }
};
