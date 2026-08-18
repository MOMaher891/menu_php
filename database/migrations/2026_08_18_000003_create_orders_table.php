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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type'); // dine_in, delivery, takeaway
            $table->string('status'); // completed, cancelled, refunded
            $table->decimal('total_amount', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0.00);
            $table->decimal('tax_amount', 10, 2)->default(0.00);
            $table->decimal('delivery_fee', 10, 2)->default(0.00);
            $table->text('special_instructions')->nullable();
            
            // Dine-in context fields
            $table->string('floor_name')->nullable();
            $table->string('table_number')->nullable();
            $table->string('serving_captain')->nullable();
            
            // Delivery context fields
            $table->text('delivery_address')->nullable();
            $table->string('assigned_driver')->nullable();
            $table->timestamp('delivery_time')->nullable();
            
            // Takeaway context fields
            $table->string('pickup_token')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
