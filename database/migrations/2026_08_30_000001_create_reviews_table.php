<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('table_id')->nullable()->constrained('tables')->nullOnDelete();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('customer_phone')->nullable();
            $table->json('reason_tags')->nullable();
            $table->text('feedback')->nullable();
            $table->boolean('is_redirected_to_google')->default(false);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('visited_at')->nullable();
            $table->timestamps();
        });

        // Insert default google_place_id setting if it doesn't already exist
        if (Schema::hasTable('settings')) {
            $exists = DB::table('settings')->where('key', 'google_place_id')->exists();
            if (!$exists) {
                DB::table('settings')->insert([
                    'key' => 'google_place_id',
                    'value' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
        if (Schema::hasTable('settings')) {
            DB::table('settings')->where('key', 'google_place_id')->delete();
        }
    }
};
