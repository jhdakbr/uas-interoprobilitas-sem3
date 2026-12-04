<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed the initial application users.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Admin Kampus',
                'email' => 'admin@kampus.test',
                'password' => 'Admin123!',
                'role' => UserRole::Admin,
            ],
            [
                'name' => 'Petugas Kampus',
                'email' => 'petugas@kampus.test',
                'password' => 'Petugas123!',
                'role' => UserRole::Petugas,
            ],
            [
                'name' => 'Mahasiswa Kampus',
                'email' => 'mahasiswa@kampus.test',
                'password' => 'Mahasiswa123!',
                'role' => UserRole::Mahasiswa,
            ],
        ];

        foreach ($users as $user) {
            User::query()->updateOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => Hash::make($user['password']),
                    'role' => $user['role'],
                ],
            );
        }
    }
}
