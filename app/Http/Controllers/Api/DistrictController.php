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

    public function byCity(City $city)
    {
        return DistrictResource::collection($city->districts()->orderBy('code')->paginate(10));
    }

    public function store(DistrictRequest $request)
    {
        $district = District::create($request->validated());

        return new DistrictResource($district);
    }

    public function show(District $district)
    {
        $district->load('city');

        return new DistrictResource($district);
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
}
