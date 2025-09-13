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
        Schema::create('fuel_consumptions', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('vehicle_id')->nullable(false);
            $table->uuid('driver_id')->nullable(false);
            $table->date('date')->nullable(false);
            $table->decimal('fuel_amount', 8, 2)->nullable(false);
            $table->decimal('cost_per_liter', 8, 2)->nullable(false);
            $table->decimal('total_cost', 10, 2)->nullable(false);
            $table->decimal('odometer_reading', 10, 2)->nullable(false);
            $table->string('fuel_type', 50)->nullable(false);
            $table->string('station_name', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('vehicle_id')->references('id')->on('vehicles');
            $table->foreign('driver_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fuel_consumptions');
    }
};
