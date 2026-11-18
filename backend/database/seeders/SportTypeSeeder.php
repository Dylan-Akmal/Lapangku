<?php

namespace Database\Seeders;

use App\Models\SportType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SportTypeSeeder extends Seeder
{
    public function run(): void
    {
        $names = ['Futsal', 'Badminton', 'Basket', 'Mini Soccer', 'Voli', 'Tenis'];

        foreach ($names as $name) {
            SportType::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            );
        }
    }
}