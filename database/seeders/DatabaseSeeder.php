<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create Default Admin User
        User::create([
            'name' => 'Gourmet Admin',
            'email' => 'admin@menu.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);
    }
}
