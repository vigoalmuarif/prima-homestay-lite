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
        Schema::create('service_transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_transaction_id')->constrained('service_transactions')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->restrictOnDelete();
            $table->string('service_name_snapshot');
            $table->unsignedBigInteger('unit_price_snapshot'); // Rupiah per unit
            $table->unsignedBigInteger('cost_price_snapshot')->nullable(); // Harga modal snapshot
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('line_total'); // unit_price_snapshot * quantity
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_transaction_items');
    }
};
