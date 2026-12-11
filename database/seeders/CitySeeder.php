<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Province;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    public function run(): void
    {
        $province = Province::where('code', 'KALTENG')->firstOrFail();

        City::create([
            'province_id' => $province->id,
            'code' => '62.71',
            'name' => 'Kota Palangka Raya',
        ]);
        City::create([
            'province_id' => $province->id,
            'code' => '62.01',
            'name' => 'Kotawaringin Barat',
        ]);
        City::create([
            'province_id' => $province->id,
            'code' => '62.02',
            'name' => 'Kotawaringin Timur',
        ]);
        City::create([
            'province_id' => $province->id,
            'code' => '62.03',
            'name' => 'Kapuas',
        ]);
        City::create([
            'province_id' => $province->id,
            'code' => '62.04',
            'name' => 'Barito Selatan',
        ]);
    }
}
