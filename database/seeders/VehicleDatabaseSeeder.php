<?php

namespace Database\Seeders;

use App\Enums\VehicleStatus;
use App\Models\Office;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class VehicleDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $vehicleTypes = VehicleType::query()->get();
        $offices = Office::query()->get();

        $vehicles = [
            [
                'vehicle_type_id' => $vehicleTypes->where('name', 'Angkutan Orang')->first()->id,
                'office_id' => $offices->shuffle()->first()->id,
                'license_plate' => 'B 1234 ABC',
                'brand' => 'Toyota',
                'model' => 'Hiace',
                'year' => 2020,
                'fuel_consumption' => 10.5,
                'is_rented' => false,
                'rental_company' => null,
                'status' => VehicleStatus::AVAILABLE,
            ],
            [
                'vehicle_type_id' => $vehicleTypes->where('name', 'Angkutan Orang')->first()->id,
                'office_id' => $offices->shuffle()->first()->id,
                'license_plate' => 'B 5678 DEF',
                'brand' => 'Mitsubishi',
                'model' => 'Pajero',
                'year' => 2021,
                'fuel_consumption' => 8.2,
                'is_rented' => false,
                'rental_company' => null,
                'status' => VehicleStatus::AVAILABLE,
            ],
            [
                'vehicle_type_id' => $vehicleTypes->where('name', 'Angkutan Barang')->first()->id,
                'office_id' => $offices->shuffle()->first()->id,
                'license_plate' => 'D 9012 GHI',
                'brand' => 'Hino',
                'model' => 'Dutro',
                'year' => 2019,
                'fuel_consumption' => 6.5,
                'is_rented' => false,
                'rental_company' => null,
                'status' => VehicleStatus::IN_USE,
            ],
            [
                'vehicle_type_id' => $vehicleTypes->where('name', 'Angkutan Barang')->first()->id,
                'office_id' => $offices->shuffle()->first()->id,
                'license_plate' => 'D 3456 JKL',
                'brand' => 'Isuzu',
                'model' => 'Elf',
                'year' => 2022,
                'fuel_consumption' => 7.8,
                'is_rented' => true,
                'rental_company' => 'PT Sewa Kendaraan Nusantara',
                'status' => VehicleStatus::AVAILABLE,
            ],
        ];

        foreach ($vehicles as $vehicle) {
            Vehicle::query()->updateOrCreate(
                ['license_plate' => $vehicle['license_plate']],
                $vehicle
            );
        }
    }
}
