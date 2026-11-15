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
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            // Tipe sumber: room_charge, early_checkin_surcharge, vehicle_rental, service_order, meal_excess, custom
            $table->string('source_type')->index();
            $table->unsignedBigInteger('source_id')->nullable()->index();
            $table->string('description_snapshot');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_price_snapshot'); // Rupiah integer
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('line_total'); // (quantity * unit_price_snapshot) - discount_amount
            $table->text('notes')->nullable();
            $table->timestamps();

            // Pencegahan penagihan ganda per sumber item (BR-BIL-07, ADR 0004)
            $table->unique(['invoice_id', 'source_type', 'source_id'], 'unique_invoice_source_item');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
