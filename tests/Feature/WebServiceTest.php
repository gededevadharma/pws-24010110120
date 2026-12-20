<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class WebServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $operator;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        if (! config('jwt.secret')) {
            config(['jwt.secret' => 'testing-secret-webservice-praktikum']);
        }

        $this->seed();

        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->operator = User::where('email', 'operator@example.com')->firstOrFail();
        $this->user = User::where('email', 'user@example.com')->firstOrFail();
    }

    private function tokenFor(User $user): string
    {
        return JWTAuth::fromUser($user);
    }

    private function kalteng(): Province
    {
        return Province::where('code', 'KALTENG')->firstOrFail();
    }

    // --- Seeder (Tugas 1 & 2) ---

    public function test_seeder_has_kalteng_cities_and_two_districts_each(): void
    {
        $cities = City::orderBy('code')->get();

        $this->assertCount(5, $cities);
        $this->assertTrue($cities->every(fn ($c) => $c->province_id === $this->kalteng()->id));
        $this->assertSame('62.71', $cities->last()->code);

        $this->assertSame(10, District::count());
        foreach ($cities as $city) {
            $this->assertGreaterThanOrEqual(2, District::where('city_id', $city->id)->count());
        }
    }

    // --- Autentikasi (Modul 11 & Tugas 3) ---

    public function test_login_admin_and_wrong_password(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'admin123',
        ])->assertOk()->assertJsonStructure(['access_token', 'token_type', 'expires_in'])
            ->assertJsonPath('expires_in', 3600);

        $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'salah',
        ])->assertUnauthorized()->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_endpoints_require_token(): void
    {
        $this->getJson('/api/cities')->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
        $this->getJson('/api/districts')->assertUnauthorized();
        $this->getJson('/api/provinces/1/cities')->assertUnauthorized();
        $this->getJson('/api/cities/1/districts')->assertUnauthorized();
        $this->postJson('/api/cities', [])->assertUnauthorized();
        $this->postJson('/api/cities/1/restore')->assertUnauthorized();

        $this->withHeader('Authorization', 'Bearer token-rusak')
            ->getJson('/api/cities')->assertUnauthorized();
    }

    public function test_api_responses_carry_request_id_header(): void
    {
        $this->withHeader('Authorization', 'Bearer '.$this->tokenFor($this->admin))
            ->getJson('/api/cities')
            ->assertOk()
            ->assertHeader('X-Request-Id');
    }

    // --- Hak akses peran (Tugas 3) ---

    public function test_user_can_read_but_not_write(): void
    {
        $headers = ['Authorization' => 'Bearer '.$this->tokenFor($this->user)];

        $this->withHeaders($headers)->getJson('/api/cities')->assertOk();
        $this->withHeaders($headers)->getJson('/api/cities/1/districts')->assertOk();
        $this->withHeaders($headers)->getJson('/api/districts/1')->assertOk();

        $this->withHeaders($headers)->postJson('/api/cities', [
            'province_id' => $this->kalteng()->id, 'code' => '99.99', 'name' => 'Kota Uji',
        ])->assertForbidden()->assertJsonPath('message', 'This action is unauthorized.');

        $this->assertDatabaseMissing('cities', ['code' => '99.99']);
    }

    public function test_operator_writes_regions_but_not_provinces_or_restore(): void
    {
        $headers = ['Authorization' => 'Bearer '.$this->tokenFor($this->operator)];

        $city = $this->withHeaders($headers)->postJson('/api/cities', [
            'province_id' => $this->kalteng()->id, 'code' => '99.99', 'name' => 'Kota Uji',
        ])->assertCreated()->assertJsonPath('data.code', '99.99')->json('data');

        $this->withHeaders($headers)->postJson('/api/provinces', [
            'code' => 'UJI', 'name' => 'Provinsi Uji',
        ])->assertForbidden();

        $this->withHeaders($headers)->deleteJson('/api/cities/'.$city['id'])->assertNoContent();

        $this->withHeaders($headers)->postJson('/api/cities/'.$city['id'].'/restore')
            ->assertForbidden()->assertJsonPath('message', 'This action is unauthorized.');

        $this->assertSoftDeleted('cities', ['id' => $city['id']]);
    }

    // --- CRUD City (Tugas 1) + aturan lama tetap berlaku untuk admin ---

    public function test_city_listing_detail_and_errors(): void
    {
        $headers = ['Authorization' => 'Bearer '.$this->tokenFor($this->admin)];

        $response = $this->withHeaders($headers)->getJson('/api/cities')->assertOk();
        $codes = collect($response->json('data'))->pluck('code');
        $this->assertSame($codes->sort()->values()->all(), $codes->all());
        $response->assertJsonStructure(['links', 'meta']);

        $this->withHeaders($headers)->getJson('/api/provinces/'.$this->kalteng()->id.'/cities')
            ->assertOk()->assertJsonCount(5, 'data');
        $this->withHeaders($headers)->getJson('/api/provinces/99999/cities')
            ->assertNotFound()->assertJsonPath('message', 'Data not found.');

        $city = City::where('code', '62.71')->firstOrFail();
        $this->withHeaders($headers)->getJson('/api/cities/'.$city->id)
            ->assertOk()
            ->assertJsonPath('data.province.code', 'KALTENG')
            ->assertJsonPath('data.name', 'Kota Palangka Raya');

        $this->withHeaders($headers)->getJson('/api/cities/99999')
            ->assertNotFound()->assertJsonPath('message', 'Data not found.');
        $this->withHeaders($headers)->getJson('/api/tes')
            ->assertNotFound()->assertJsonPath('message', 'Endpoint not found.');
    }

    public function test_city_validation_put_patch_and_409(): void
    {
        $headers = ['Authorization' => 'Bearer '.$this->tokenFor($this->admin)];
        $provinceId = $this->kalteng()->id;

        // Kode kembar -> 422 di code
        $this->withHeaders($headers)->postJson('/api/cities', [
            'province_id' => $provinceId, 'code' => '62.71', 'name' => 'Duplikat',
        ])->assertUnprocessable()->assertJsonValidationErrors('code');

        // Induk tidak ada -> 422 di province_id
        $this->withHeaders($headers)->postJson('/api/cities', [
            'province_id' => 99999, 'code' => '99.98', 'name' => 'X',
        ])->assertUnprocessable()->assertJsonValidationErrors('province_id');

        $city = $this->withHeaders($headers)->postJson('/api/cities', [
            'province_id' => $provinceId, 'code' => '99.99', 'name' => 'Kota Uji',
        ])->assertCreated()->json('data');

        // PUT wajib lengkap -> 422 kalau hanya name
        $this->withHeaders($headers)->putJson('/api/cities/'.$city['id'], [
            'name' => 'X',
        ])->assertUnprocessable();

        // PATCH boleh sebagian, kode tidak berubah
        $this->withHeaders($headers)->patchJson('/api/cities/'.$city['id'], [
            'name' => 'Kota Uji Baru',
        ])->assertOk()->assertJsonPath('data.name', 'Kota Uji Baru')
            ->assertJsonPath('data.code', '99.99');

        // Provinsi yang masih punya kota tidak boleh dihapus
        $this->withHeaders($headers)->deleteJson('/api/provinces/'.$provinceId)
            ->assertStatus(409)->assertJsonPath('message', 'Province still has cities.');

        // Kota yang masih punya kecamatan tidak boleh dihapus
        $seededCity = City::where('code', '62.71')->firstOrFail();
        $this->withHeaders($headers)->deleteJson('/api/cities/'.$seededCity->id)
            ->assertStatus(409)->assertJsonPath('message', 'City still has districts.');

        // Hapus kota tanpa kecamatan -> 204 soft delete
        $this->withHeaders($headers)->deleteJson('/api/cities/'.$city['id'])->assertNoContent();
        $this->assertSoftDeleted('cities', ['id' => $city['id']]);
    }

    // --- CRUD District (Tugas 2) ---

    public function test_district_listing_detail_and_validation(): void
    {
        $headers = ['Authorization' => 'Bearer '.$this->tokenFor($this->admin)];
        $city = City::where('code', '62.71')->firstOrFail();

        $this->withHeaders($headers)->getJson('/api/cities/'.$city->id.'/districts')
            ->assertOk()->assertJsonCount(2, 'data');
        $this->withHeaders($headers)->getJson('/api/cities/99999/districts')
            ->assertNotFound()->assertJsonPath('message', 'Data not found.');

        $district = District::where('code', '62.71.01')->firstOrFail();
        $this->withHeaders($headers)->getJson('/api/districts/'.$district->id)
            ->assertOk()
            ->assertJsonPath('data.city.code', '62.71')
            ->assertJsonPath('data.name', 'Pahandut');

        $this->withHeaders($headers)->postJson('/api/districts', [
            'city_id' => 99999, 'code' => '99.99.01', 'name' => 'X',
        ])->assertUnprocessable()->assertJsonValidationErrors('city_id');

        $created = $this->withHeaders($headers)->postJson('/api/districts', [
            'city_id' => $city->id, 'code' => '62.71.99', 'name' => 'Kecamatan Uji',
        ])->assertCreated()->assertJsonPath('data.city_id', $city->id)->json('data');

        $this->withHeaders($headers)->patchJson('/api/districts/'.$created['id'], [
            'name' => 'Kecamatan Uji Baru',
        ])->assertOk()->assertJsonPath('data.code', '62.71.99');

        $this->withHeaders($headers)->deleteJson('/api/districts/'.$created['id'])
            ->assertNoContent();
        $this->withHeaders($headers)->getJson('/api/districts/'.$created['id'])
            ->assertNotFound()->assertJsonPath('message', 'Data not found.');
    }

    // --- Restore (Tugas 3) ---

    public function test_admin_restores_city_and_district(): void
    {
        $headers = ['Authorization' => 'Bearer '.$this->tokenFor($this->admin)];

        // City: buat, hapus, restore (200), restore lagi -> 404
        $city = $this->withHeaders($headers)->postJson('/api/cities', [
            'province_id' => $this->kalteng()->id, 'code' => '99.99', 'name' => 'Kota Uji',
        ])->assertCreated()->json('data');

        $this->withHeaders($headers)->deleteJson('/api/cities/'.$city['id'])->assertNoContent();
        $this->withHeaders($headers)->postJson('/api/cities/'.$city['id'].'/restore')
            ->assertOk()->assertJsonPath('data.code', '99.99')
            ->assertJsonPath('data.province.code', 'KALTENG');
        $this->assertNotSoftDeleted('cities', ['id' => $city['id']]);

        $this->withHeaders($headers)->postJson('/api/cities/'.$city['id'].'/restore')
            ->assertNotFound()->assertJsonPath('message', 'Data not found.');
        $this->withHeaders($headers)->postJson('/api/cities/99999/restore')
            ->assertNotFound()->assertJsonPath('message', 'Data not found.');

        // District: buat di kota itu, hapus, restore (200)
        $district = $this->withHeaders($headers)->postJson('/api/districts', [
            'city_id' => $city['id'], 'code' => '99.99.01', 'name' => 'Kecamatan Uji',
        ])->assertCreated()->json('data');

        $this->withHeaders($headers)->deleteJson('/api/districts/'.$district['id'])->assertNoContent();
        $this->withHeaders($headers)->postJson('/api/districts/'.$district['id'].'/restore')
            ->assertOk()->assertJsonPath('data.code', '99.99.01');
        $this->assertNotSoftDeleted('districts', ['id' => $district['id']]);
    }

    public function test_restore_blocked_when_parent_deleted(): void
    {
        $headers = ['Authorization' => 'Bearer '.$this->tokenFor($this->admin)];

        // City tidak bisa kembali jika provinsinya terhapus -> 409
        $province = $this->withHeaders($headers)->postJson('/api/provinces', [
            'code' => 'UJI', 'name' => 'Provinsi Uji',
        ])->assertCreated()->json('data');

        $city = $this->withHeaders($headers)->postJson('/api/cities', [
            'province_id' => $province['id'], 'code' => '88.01', 'name' => 'Kota Uji',
        ])->assertCreated()->json('data');

        $this->withHeaders($headers)->deleteJson('/api/cities/'.$city['id'])->assertNoContent();
        $this->withHeaders($headers)->deleteJson('/api/provinces/'.$province['id'])->assertNoContent();

        $this->withHeaders($headers)->postJson('/api/cities/'.$city['id'].'/restore')
            ->assertStatus(409)->assertJsonPath('message', 'Province is deleted.');
        $this->assertSoftDeleted('cities', ['id' => $city['id']]);

        // District tidak bisa kembali jika kotanya terhapus -> 409
        $district = District::where('code', '62.71.01')->firstOrFail();
        $cityWithDistrict = City::where('code', '62.71')->firstOrFail();

        // Hapus kedua kecamatan kota itu dulu agar kotanya bisa dihapus
        District::where('city_id', $cityWithDistrict->id)->delete();

        $this->withHeaders($headers)->deleteJson('/api/cities/'.$cityWithDistrict->id)
            ->assertNoContent();

        $this->withHeaders($headers)->postJson('/api/districts/'.$district->id.'/restore')
            ->assertStatus(409)->assertJsonPath('message', 'City is deleted.');
        $this->assertSoftDeleted('districts', ['id' => $district->id]);
    }
}
