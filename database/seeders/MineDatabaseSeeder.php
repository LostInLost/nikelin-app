<?php

namespace Database\Seeders;

use App\Models\Mine;
use App\Models\Region;
use Illuminate\Database\Seeder;

class MineDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $regions = Region::query()->get();

        $mines = [
            [
                'region_id' => $regions->where('name', 'Sulawesi Tenggara')->first()->id,
                'name' => 'Tambang Pomalaa',
                'location' => 'Pomalaa, Sulawesi Tenggara',
            ],
            [
                'region_id' => $regions->where('name', 'Sulawesi Tenggara')->first()->id,
                'name' => 'Tambang Kolaka',
                'location' => 'Kolaka, Sulawesi Tenggara',
            ],
            [
                'region_id' => $regions->where('name', 'Pulau Halmahera')->first()->id,
                'name' => 'Tambang Weda Bay',
                'location' => 'Pulau Halmahera',
            ],
            [
                'region_id' => $regions->where('name', 'Pulau Obi')->first()->id,
                'name' => 'Tambang Obi',
                'location' => 'Pulau Obi',
            ],
            [
                'region_id' => $regions->where('name', 'Pulau Obi')->first()->id,
                'name' => 'Tambang Raja Ampat',
                'location' => 'Raja Ampat, Papua Barat',
            ],
            [
                'region_id' => $regions->where('name', 'Papua Barat')->first()->id,
                'name' => 'Tambang Sorong',
                'location' => 'Sorong, Papua Barat',
            ],
        ];

        foreach ($mines as $mine) {
            Mine::query()->updateOrCreate(
                ['name' => $mine['name']],
                $mine
            );
        }
    }
}
