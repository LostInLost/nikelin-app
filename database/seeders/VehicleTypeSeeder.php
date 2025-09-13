<?php

namespace Database\Seeders;

use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class VehicleTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $vehicleTypes = [
            [
                'name' => 'Angkutan Orang',
                'description' => 'Kendaraan untuk mengangkut orang',
            ],
            [
                'name' => 'Angkutan Barang',
                'description' => 'Kendaraan untuk mengangkut barang',
            ],
        ];

        foreach ($vehicleTypes as $type) {
            VehicleType::query()->updateOrCreate($type);
        }
    }
}
