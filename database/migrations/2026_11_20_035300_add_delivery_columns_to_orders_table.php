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
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'estimated_delivery_time')) {
                $table->string('estimated_delivery_time')->nullable()->after('delivery_time');
            }
            if (!Schema::hasColumn('orders', 'delivery_area_id')) {
                $table->unsignedBigInteger('delivery_area_id')->nullable()->after('customer_id');
            }
            if (!Schema::hasColumn('orders', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->nullable()->after('id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'estimated_delivery_time')) {
                $table->dropColumn('estimated_delivery_time');
            }
            if (Schema::hasColumn('orders', 'delivery_area_id')) {
                $table->dropColumn('delivery_area_id');
            }
            if (Schema::hasColumn('orders', 'branch_id')) {
                $table->dropColumn('branch_id');
            }
        });
    }
};
