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
        Schema::create('vehicles', function (Blueprint $table) {
            $table->uuid('id')->primary()->default(DB::raw('gen_random_uuid()'));
            $table->uuid('vehicle_type_id')->nullable();
            $table->uuid('office_id')->nullable();
            $table->string('license_plate', 20)->nullable(false)->unique();
            $table->string('brand', 100)->nullable(false);
            $table->string('model', 100)->nullable(false);
            $table->integer('year')->nullable();
            $table->decimal('fuel_consumption', 8, 2)->nullable();
            $table->boolean('is_rented')->default(false);
            $table->string('rental_company', 255)->nullable();
            $table->string('status', 20)->default('available');
            $table->timestamps();

            $table->foreign('vehicle_type_id')->references('id')->on('vehicle_types');
            $table->foreign('office_id')->references('id')->on('offices');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
