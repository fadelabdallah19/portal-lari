<?php

namespace Database\Seeders;

use App\Models\JerseySize;
use Illuminate\Database\Seeder;

class JerseySizeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'] as $index => $size) {
            JerseySize::query()->firstOrCreate(
                ['size' => $size],
                ['sort_order' => $index + 1],
            );
        }
    }
}
