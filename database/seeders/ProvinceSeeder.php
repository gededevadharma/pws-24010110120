<?php

namespace Database\Seeders;

use App\Models\Province;
use Illuminate\Database\Seeder;

class ProvinceSeeder extends Seeder
{
    public function run(): void
    {
        Province::create(['code' => 'NTB', 'name' => 'Nusa Tenggara Barat']);
        Province::create(['code' => 'NTT', 'name' => 'Nusa Tenggara Timur']);
        Province::create(['code' => 'KALTENG', 'name' => 'Kalimantan Tengah']);
    }
}
