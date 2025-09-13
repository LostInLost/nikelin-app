<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

class RegionDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $regions = [
            'Sulawesi Tenggara',
            'Maluku Utara',
            'Papua Barat',
            'Papua',
            'Pulau Halmahera',
            'Pulau Obi',
        ];

        foreach ($regions as $region) {
            Region::query()->updateOrCreate([
                'name' => $region,
            ]);
        }
    }
}
