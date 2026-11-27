<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\City;
use App\Models\Distance;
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
        $cities = [
            'Jakarta',
            'Bandung',
            'Surabaya',
            'Yogyakarta',
            'Denpasar',
            'Medan',
            'Makassar',
            'Semarang',
        ];

        foreach ($cities as $city) {
            City::firstOrCreate(['name' => $city]);
        }

        $distances = [
            ['code' => '5K', 'km' => 5.00],
            ['code' => '10K', 'km' => 10.00],
            ['code' => 'HM', 'km' => 21.10],
            ['code' => 'FM', 'km' => 42.20],
        ];

        foreach ($distances as $distance) {
            Distance::firstOrCreate(
                ['code' => $distance['code']],
                ['km' => $distance['km']],
            );
        }

        $admin = User::firstOrCreate(
            ['email' => 'admin@portal.test'],
            [
                'name' => 'Admin Portal',
                'password' => 'password',
            ],
        );

        $admin->forceFill([
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ])->save();

        $this->call([
            DemoEventSeeder::class,
        ]);
    }
}
