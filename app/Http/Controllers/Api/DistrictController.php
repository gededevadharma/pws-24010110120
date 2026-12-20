<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DistrictRequest;
use App\Http\Resources\DistrictResource;
use App\Models\City;
use App\Models\District;

class DistrictController extends Controller
{
    public function index()
    {
        return DistrictResource::collection(District::orderBy('code')->paginate(10));
    }

    /** GET /cities/{city}/districts */
    public function byCity(City $city)
    {
        return DistrictResource::collection($city->districts()->orderBy('code')->paginate(10));
    }

    public function store(DistrictRequest $request)
    {
        return new DistrictResource(District::create($request->validated()));
    }

    public function show(District $district)
    {
        return new DistrictResource($district->load('city'));
    }

    public function update(DistrictRequest $request, District $district)
    {
        $district->update($request->validated());

        return new DistrictResource($district);
    }

    public function destroy(District $district)
    {
        $district->delete();

        return response()->noContent();
    }

    /** POST /districts/{id}/restore - khusus admin (Gate restore-regions di route) */
    public function restore(int $id)
    {
        $district = District::onlyTrashed()->findOrFail($id);

        // Kecamatan tidak boleh kembali jika kotanya masih terhapus
        abort_if(City::onlyTrashed()->whereKey($district->city_id)->exists(), 409, 'City is deleted.');

        $district->restore();

        return new DistrictResource($district->load('city'));
    }
}
