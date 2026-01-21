<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ServiceGroup;

class ServiceGroupSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Fruits', 'Vegetables', 'Meat'] as $name) {
            ServiceGroup::firstOrCreate(['name' => $name]);
        }
    }
}
