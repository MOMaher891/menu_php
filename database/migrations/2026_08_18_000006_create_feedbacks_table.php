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
        Schema::create('feedbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            $table->integer('rating_food_quality')->default(5);
            $table->integer('rating_service')->default(5);
            $table->integer('rating_cleanliness')->default(5);
            $table->integer('rating_atmosphere')->default(5);
            $table->string('category'); // compliment, suggestion, complaint
            $table->text('comment')->nullable();
            $table->json('attachments')->nullable(); // photo file paths
            $table->string('resolution_status')->default('pending'); // pending, resolved, ignored
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('feedbacks');
    }
};
