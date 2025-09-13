<?php

namespace Database\Seeders;

use App\Models\BookingStatus;
use Illuminate\Database\Seeder;

class BookingStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $bookingStatuses = [
            [
                'name' => 'Pending',
                'description' => 'Menunggu persetujuan level 1',
            ],
            [
                'name' => 'Approved Level 1',
                'description' => 'Disetujui level 1, menunggu level 2',
            ],
            [
                'name' => 'Approved',
                'description' => 'Disetujui seluruh level',
            ],
            [
                'name' => 'Rejected',
                'description' => 'Ditolak',
            ],
            [
                'name' => 'In Use',
                'description' => 'Sedang digunakan',
            ],
            [
                'name' => 'Completed',
                'description' => 'Selesai digunakan',
            ],
        ];

        foreach ($bookingStatuses as $status) {
            BookingStatus::query()->updateOrCreate($status);
        }
    }
}
