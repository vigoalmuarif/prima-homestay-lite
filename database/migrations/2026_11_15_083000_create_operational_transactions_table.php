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
        Schema::create('operational_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number')->unique();
            $table->foreignId('category_id')->constrained('operational_categories')->restrictOnDelete();
            $table->string('transaction_type'); // income, expense
            $table->date('transaction_date');
            $table->unsignedBigInteger('amount'); // Rupiah integer
            $table->text('description');
            $table->string('attachment_path')->nullable();
            $table->string('status')->default('completed'); // completed, voided
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();
            $table->timestamps();

            $table->index(['transaction_date', 'transaction_type', 'status'], 'idx_ops_date_type_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('operational_transactions');
    }
};
