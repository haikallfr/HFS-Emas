<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MinimalAccessSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $roleUsers = [
            ['email' => 'haikal@local.test', 'name' => 'haikal', 'role' => 'super_admin', 'password' => 'haikal123'],
            ['email' => 'owner@local.test', 'name' => 'owner', 'role' => 'owner', 'password' => 'owner123'],
            ['email' => 'director@local.test', 'name' => 'director', 'role' => 'director', 'password' => 'director123'],
            ['email' => 'finance@local.test', 'name' => 'finance', 'role' => 'finance', 'password' => 'finance123'],
            ['email' => 'siteadmin@local.test', 'name' => 'siteadmin', 'role' => 'site_admin', 'password' => 'siteadmin123'],
            ['email' => 'supervisor@local.test', 'name' => 'supervisor', 'role' => 'supervisor', 'password' => 'supervisor123'],
            ['email' => 'operator@local.test', 'name' => 'operator', 'role' => 'operator', 'password' => 'operator123'],
        ];

        foreach ($roleUsers as $item) {
            User::query()->updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'role' => $item['role'],
                    'site_id' => null,
                    'equipment_model' => null,
                    'email_verified_at' => now(),
                    'password' => Hash::make($item['password']),
                ],
            );
        }
    }
}
