<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    public function run(): void
    {
        // kode city => [kode district => nama]. Kode Kemendagri Kalimantan Tengah (62.xx.xx).
        $districts = [
            '62.01' => ['62.01.01' => 'Kumai', '62.01.02' => 'Arut Selatan'],
            '62.02' => ['62.02.01' => 'Kota Besi', '62.02.02' => 'Cempaga'],
            '62.03' => ['62.03.01' => 'Selat', '62.03.02' => 'Kapuas Hilir'],
            '62.04' => ['62.04.01' => 'Jenamas', '62.04.02' => 'Dusun Hilir'],
            '62.71' => ['62.71.01' => 'Pahandut', '62.71.02' => 'Bukit Batu'],
        ];

        foreach ($districts as $cityCode => $items) {
            $city = City::where('code', $cityCode)->firstOrFail();

            foreach ($items as $code => $name) {
                District::create(['city_id' => $city->id, 'code' => $code, 'name' => $name]);
            }
        }
    }
}
