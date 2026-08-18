<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('raw_materials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('unit', ['g', 'kg', 'L', 'ml', 'pcs']);
            $table->decimal('cost_price', 10, 2)->default(0.00);
            $table->decimal('current_stock', 10, 3)->default(0.000);
            $table->decimal('low_stock_threshold', 10, 3)->default(5.000);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('raw_materials');
    }
};
