<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CityRequest;
use App\Http\Resources\CityResource;
use App\Models\City;
use App\Models\Province;

class CityController extends Controller
{
    public function index()
    {
        return CityResource::collection(City::orderBy('code')->paginate(10));
    }

    /** GET /provinces/{province}/cities */
    public function byProvince(Province $province)
    {
        return CityResource::collection($province->cities()->orderBy('code')->paginate(10));
    }

    public function store(CityRequest $request)
    {
        return new CityResource(City::create($request->validated()));
    }

    public function show(City $city)
    {
        return new CityResource($city->load('province'));
    }

    public function update(CityRequest $request, City $city)
    {
        $city->update($request->validated());

        return new CityResource($city);
    }

    public function destroy(City $city)
    {
        abort_if($city->districts()->exists(), 409, 'City still has districts.');

        $city->delete();

        return response()->noContent();
    }

    /** POST /cities/{id}/restore - khusus admin (Gate restore-regions di route) */
    public function restore(int $id)
    {
        $city = City::onlyTrashed()->findOrFail($id);

        // Kota tidak boleh kembali jika provinsinya masih terhapus
        abort_if(Province::onlyTrashed()->whereKey($city->province_id)->exists(), 409, 'Province is deleted.');

        $city->restore();

        return new CityResource($city->load('province'));
    }
}
