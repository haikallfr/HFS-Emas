<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate([
            'email' => 'haikal@local.test',
        ], [
            'name' => 'haikal',
            'role' => 'super_admin',
            'email_verified_at' => now(),
            'password' => Hash::make('haikal123'),
        ]);

        User::updateOrCreate([
            'email' => 'operator@local.test',
        ], [
            'name' => 'operator',
            'role' => 'operator',
            'equipment_model' => 'PC200',
            'email_verified_at' => now(),
            'password' => Hash::make('operator123'),
        ]);
    }
}
