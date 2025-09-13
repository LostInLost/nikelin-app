<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('usage_histories', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('booking_id')->nullable(false);
            $table->uuid('vehicle_id')->nullable(false);
            $table->uuid('driver_id')->nullable(false);
            $table->decimal('start_km', 10, 2)->nullable(false);
            $table->decimal('end_km', 10, 2)->nullable();
            $table->decimal('fuel_used', 8, 2)->nullable();
            $table->timestamp('start_time')->nullable(false);
            $table->timestamp('end_time')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('booking_id')->references('id')->on('bookings');
            $table->foreign('vehicle_id')->references('id')->on('vehicles');
            $table->foreign('driver_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('usage_histories');
    }
};
