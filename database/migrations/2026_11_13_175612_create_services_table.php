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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('service_categories')->restrictOnDelete();
            $table->string('name');
            $table->string('item_type')->default('service')->index(); // product, service
            $table->unsignedBigInteger('price'); // Rupiah integer
            $table->unsignedBigInteger('cost_price')->nullable(); // Rupiah integer harga modal
            $table->boolean('manage_stock')->default(false)->index();
            $table->integer('stock')->default(0); // On-hand stock count
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
