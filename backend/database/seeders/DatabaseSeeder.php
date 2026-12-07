<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'owner@queuekh.local'],
            [
                'name' => 'Salon Owner',
                'phone' => '012000001',
                'password' => 'password123',
                'role' => UserRole::Owner,
                'is_active' => true,
            ],
        );

        User::firstOrCreate(
            ['email' => 'staff@queuekh.local'],
            [
                'name' => 'Salon Staff',
                'phone' => '012000002',
                'password' => 'password123',
                'role' => UserRole::Staff,
                'is_active' => true,
            ],
        );

        User::firstOrCreate(
            ['email' => 'customer@queuekh.local'],
            [
                'name' => 'Sophea Customer',
                'phone' => '012000003',
                'password' => 'password123',
                'role' => UserRole::Customer,
                'is_active' => true,
            ],
        );

        $this->call([
            SalonSettingSeeder::class,
            ServiceSeeder::class,
        ]);
    }
}
