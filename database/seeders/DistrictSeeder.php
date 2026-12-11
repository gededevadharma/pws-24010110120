<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    public function run(): void
    {
        $palangkaRaya = City::where('code', '62.71')->firstOrFail();
        $kobar = City::where('code', '62.01')->firstOrFail();
        $kotim = City::where('code', '62.02')->firstOrFail();
        $kapuas = City::where('code', '62.03')->firstOrFail();
        $barsel = City::where('code', '62.04')->firstOrFail();

        District::create(['city_id' => $palangkaRaya->id, 'code' => '62.71.01', 'name' => 'Pahandut']);
        District::create(['city_id' => $palangkaRaya->id, 'code' => '62.71.02', 'name' => 'Jekan Raya']);
        District::create(['city_id' => $kobar->id, 'code' => '62.01.01', 'name' => 'Arut Selatan']);
        District::create(['city_id' => $kobar->id, 'code' => '62.01.02', 'name' => 'Kumai']);
        District::create(['city_id' => $kotim->id, 'code' => '62.02.01', 'name' => 'Mentawa Baru Ketapang']);
        District::create(['city_id' => $kotim->id, 'code' => '62.02.02', 'name' => 'Baamang']);
        District::create(['city_id' => $kapuas->id, 'code' => '62.03.01', 'name' => 'Selat']);
        District::create(['city_id' => $kapuas->id, 'code' => '62.03.02', 'name' => 'Kapuas Hilir']);
        District::create(['city_id' => $barsel->id, 'code' => '62.04.01', 'name' => 'Dusun Selatan']);
        District::create(['city_id' => $barsel->id, 'code' => '62.04.02', 'name' => 'Dusun Hilir']);
    }
}
