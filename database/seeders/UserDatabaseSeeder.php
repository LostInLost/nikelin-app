<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Administrator',
                'email' => 'admin@sekawan.com',
                'role' => UserRole::ADMIN,
                'position' => 'Administrator',
                'can_approve' => true,
                'password' => Hash::make('google'),
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'driver@sekawan.com',
                'role' => UserRole::USER,
                'position' => 'Driver',
                'can_approve' => false,
                'password' => Hash::make('google'),
            ],
            [
                'name' => 'Losiento palamos',
                'email' => 'driver2@sekawan.com',
                'role' => UserRole::USER,
                'position' => 'Driver',
                'can_approve' => false,
                'password' => Hash::make('google'),
            ],
            [
                'name' => 'Escofador',
                'email' => 'driver3@sekawan.com',
                'role' => UserRole::USER,
                'position' => 'Driver',
                'can_approve' => false,
                'password' => Hash::make('google'),
            ],
            [
                'name' => 'Anton Wijaya',
                'email' => 'approver@sekawan.com',
                'role' => UserRole::APPROVER,
                'position' => 'Manager Operasional',
                'can_approve' => true,
                'password' => Hash::make('google'),
            ],
            [
                'name' => 'Affansyah Hanan Windharto',
                'email' => 'approver2@sekawan.com',
                'role' => UserRole::APPROVER,
                'position' => 'Direktur Operasional',
                'can_approve' => true,
                'password' => Hash::make('google'),
            ],
        ];

        foreach ($users as $user) {
            User::query()->updateOrCreate(
                [
                    'email' => $user['email'],
                ],
                [
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'position' => $user['position'],
                    'can_approve' => $user['can_approve'],
                    'role' => $user['role'],
                    'password' => $user['password'],
                ]
            );
        }
    }
}
