<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Distance;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            'Jakarta',
            'Bandung',
            'Surabaya',
            'Yogyakarta',
            'Denpasar',
            'Medan',
            'Makassar',
            'Semarang',
        ] as $city) {
            City::query()->firstOrCreate(['name' => $city]);
        }

        foreach ([
            ['code' => '5K', 'km' => 5.00],
            ['code' => '10K', 'km' => 10.00],
            ['code' => 'HM', 'km' => 21.10],
            ['code' => 'FM', 'km' => 42.20],
        ] as $distance) {
            Distance::query()->firstOrCreate(
                ['code' => $distance['code']],
                ['km' => $distance['km']],
            );
        }

        $this->call(JerseySizeSeeder::class);
    }
}
