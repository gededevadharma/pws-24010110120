<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Province;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    public function run(): void
    {
        // Kalimantan Tengah (KALTENG) sesuai perhitungan NIM di README
        $province = Province::where('code', 'KALTENG')->firstOrFail();

        // Kode Kemendagri Kalimantan Tengah (62.xx)
        $cities = [
            '62.01' => 'Kabupaten Kotawaringin Barat',
            '62.02' => 'Kabupaten Kotawaringin Timur',
            '62.03' => 'Kabupaten Kapuas',
            '62.04' => 'Kabupaten Barito Selatan',
            '62.71' => 'Kota Palangka Raya',
        ];

        foreach ($cities as $code => $name) {
            City::create(['province_id' => $province->id, 'code' => $code, 'name' => $name]);
        }
    }
}
