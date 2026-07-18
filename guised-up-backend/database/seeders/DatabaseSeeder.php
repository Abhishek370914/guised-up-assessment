<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Test User One',
            'email' => 'user1@guisedup.test',
            'password' => bcrypt('password123'),
        ]);

        User::create([
            'name' => 'Test User Two',
            'email' => 'user2@guisedup.test',
            'password' => bcrypt('password123'),
        ]);
    }
}