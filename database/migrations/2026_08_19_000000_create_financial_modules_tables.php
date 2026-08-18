<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add manager_pin to users
        Schema::table('users', function (Blueprint $table) {
            $table->string('manager_pin')->nullable()->after('password');
        });

        // 2. Create expense_categories table
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_predefined')->default(false);
            $table->timestamps();
        });

        // 3. Add expense_category_id to expenses table
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('expense_category_id')->nullable()->after('category')->constrained('expense_categories')->onDelete('set null');
        });

        // 4. Create order_refunds table
        Schema::create('order_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $table->integer('quantity');
            $table->decimal('refund_amount', 10, 2);
            $table->string('reason');
            $table->string('payment_method'); // Cash, Card
            $table->timestamps();
        });

        // 5. Create order_cancellations table
        Schema::create('order_cancellations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $table->string('item_name');
            $table->integer('quantity');
            $table->string('reason');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); // staff who requested
            $table->foreignId('approved_by')->constrained('users')->cascadeOnDelete(); // manager who approved
            $table->timestamps();
        });

        // 6. Create waste_records table
        Schema::create('waste_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('raw_material_id')->constrained('raw_materials')->cascadeOnDelete();
            $table->decimal('quantity', 10, 3);
            $table->string('reason'); // Expired, Burned, Dropped, Preparation Waste
            $table->decimal('loss_amount', 10, 2);
            $table->foreignId('logged_by')->constrained('users')->cascadeOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 7. Add due_date to purchases table
        Schema::table('purchases', function (Blueprint $table) {
            $table->date('due_date')->nullable()->after('purchase_date');
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn('due_date');
        });

        Schema::dropIfExists('waste_records');
        Schema::dropIfExists('order_cancellations');
        Schema::dropIfExists('order_refunds');

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['expense_category_id']);
            $table->dropColumn('expense_category_id');
        });

        Schema::dropIfExists('expense_categories');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('manager_pin');
        });
    }
};
