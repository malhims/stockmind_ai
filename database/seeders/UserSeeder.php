<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            [
                'email' => 'admin@stockmind.test',
            ],
            [
                'name' => 'Administrator',
                'password' => 'Admin@123',
                'role' => 'admin',
                'status' => true,
            ]
        );

        User::updateOrCreate(
            [
                'email' => 'petugas@stockmind.test',
            ],
            [
                'name' => 'Petugas Gudang',
                'password' => 'Petugas@123',
                'role' => 'petugas',
                'status' => true,
            ]
        );
    }
}
