<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveCityRequest;
use App\Http\Resources\CityResource;
use App\Models\City;

class CityController extends Controller
{
    public function index()
    {
        return CityResource::collection(City::orderBy('id')->get());
    }

    public function show(City $city): CityResource
    {
        return new CityResource($city);
    }

    public function store(SaveCityRequest $request)
    {
        $city = new City;
        $city->saveWithImage($request->validated());

        return (new CityResource($city))->response()->setStatusCode(201);
    }

    public function update(SaveCityRequest $request, City $city): CityResource
    {
        $city->saveWithImage($request->validated());

        return new CityResource($city);
    }
}
