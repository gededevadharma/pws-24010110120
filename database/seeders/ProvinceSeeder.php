<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\Province;

class ProvinceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Province::create([
            'code' => 'NTB', 'name' => 'Nusa Tenggara Barat'
        ]);
        Province::create([
            'code' => 'NTT', 'name' => 'Nusa Tenggara Timur'
        ]);
        // Provinsi sesuai NIM 24010110120: (20 mod 38) + 1 = 21 -> Kalimantan Tengah
        Province::create([
            'code' => 'KALTENG', 'name' => 'Kalimantan Tengah'
        ]);
    }
}
