<?php

namespace Database\Seeders;

use App\Enums\OfficeType;
use App\Models\Office;
use App\Models\Region;
use Illuminate\Database\Seeder;

class OfficeDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $regions = Region::query()->get();

        $offices = [
            [
                'type' => OfficeType::PUSAT,
                'name' => 'Kantor Pusat Jakarta',
                'address' => 'Jl. Sudirman No. 123, Jakarta',
            ],
            [
                'type' => OfficeType::CABANG,
                'name' => 'Kantor Cabang Halmahera',
                'address' => 'Jl. Tambang No. 45, Halmahera',
            ],
        ];

        foreach ($offices as $office) {
            $office['region_id'] = $regions->pluck('id')->shuffle()->first();

            Office::query()->updateOrCreate($office);
        }
    }
}
