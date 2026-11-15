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
        Schema::table('service_transactions', function (Blueprint $table) {
            $table->string('billing_type')->default('charge_to_room')->after('status')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_transactions', function (Blueprint $table) {
            $table->dropColumn('billing_type');
        });
    }
};
