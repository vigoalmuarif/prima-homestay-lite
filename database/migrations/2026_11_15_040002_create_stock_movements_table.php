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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->string('movement_type')->index(); // in, out, adjustment, reversal
            $table->integer('quantity'); // Positif untuk in/reversal, negatif atau absolut untuk out
            $table->integer('stock_before');
            $table->integer('stock_after');
            $table->foreignId('service_transaction_id')->nullable()->constrained('service_transactions')->nullOnDelete();
            $table->dateTime('movement_date')->index();
            $table->string('reason');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
