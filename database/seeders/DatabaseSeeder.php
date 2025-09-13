<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserDatabaseSeeder::class,
            BookingStatusSeeder::class,
            VehicleTypeSeeder::class,
            RegionDatabaseSeeder::class,
            OfficeDatabaseSeeder::class,
            VehicleDatabaseSeeder::class,
            MineDatabaseSeeder::class,
        ]);
    }
}
