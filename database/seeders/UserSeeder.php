<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Yuki / Neo', 'email' => 'admin@kyata.studio', 'role' => 'admin'],
            ['name' => 'Aila', 'email' => 'petugas@kyata.studio', 'role' => 'petugas'],
        ] as $user) {
            User::updateOrCreate(['email' => $user['email']], [
                'name' => $user['name'],
                'password' => Hash::make('password'),
                'role' => $user['role'],
            ]);
        }
    }
}
