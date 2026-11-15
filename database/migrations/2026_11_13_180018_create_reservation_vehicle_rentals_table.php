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
        Schema::create('reservation_vehicle_rentals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('vehicle_name_snapshot');
            $table->unsignedBigInteger('daily_rate_snapshot')->default(0);
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('rental_days')->default(1);
            $table->dateTime('rental_start_at');
            $table->dateTime('rental_end_at');
            $table->unsignedBigInteger('agreed_price'); // Subtotal biaya sewa yang ditagihkan ke invoice (ADR 0004)
            $table->string('status')->default('active')->index(); // active, cancelled
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservation_vehicle_rentals');
    }
};
