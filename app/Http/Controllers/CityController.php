<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCityRequest;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class CityController extends Controller
{
    public function index()
    {
        $cities = City::with('user')->orderBy('id')->get();

        return view('cities.index', ['cities' => $cities, 'title' => 'Города Португалии']);
    }

    public function trash()
    {
        Gate::authorize('moderate-cities');
        $cities = City::onlyTrashed()->with('user')->orderByDesc('deleted_at')->orderByDesc('id')->get();

        return view('cities.index', ['cities' => $cities, 'title' => 'Удалённые города']);
    }

    public function create()
    {
        Gate::authorize('create-city');

        return view('cities.form', ['city' => new City]);
    }

    public function checkName(Request $request, ?City $city = null)
    {
        return $this->checkField($request, 'name', $city);
    }

    public function checkField(Request $request, string $field, ?City $city = null)
    {
        $city ? Gate::authorize('manage-city', $city) : Gate::authorize('create-city');
        $request->validate([$field => SaveCityRequest::textRules($city)[$field]]);

        return response()->json(['valid' => true]);
    }

    public function store(SaveCityRequest $request)
    {
        Gate::authorize('create-city');

        $city = new City;
        $city->saveWithImage($request->validated());

        return redirect()->route('cities.show', $city)->with('status', 'Город добавлен.');
    }

    public function show(City $city)
    {
        abort_if($city->trashed() && Gate::denies('moderate-cities'), 404);

        $city->load(['user', 'comments' => function ($query) {
            $query->with('user')->latest()->orderByDesc('id');
        }]);
        $friendIds = auth()->user()?->friends()->pluck('users.id') ?? collect();

        [$previousCity, $nextCity] = $city->neighbors();

        return view('cities.show', compact('city', 'friendIds', 'previousCity', 'nextCity'));
    }

    public function edit(City $city)
    {
        Gate::authorize('manage-city', $city);

        return view('cities.form', compact('city'));
    }

    public function update(SaveCityRequest $request, City $city)
    {
        Gate::authorize('manage-city', $city);

        $city->saveWithImage($request->validated());

        return redirect()->route('cities.show', $city)->with('status', 'Изменения сохранены.');
    }

    public function destroy(City $city)
    {
        Gate::authorize('manage-city', $city);

        $city->delete();

        return redirect()->route('cities.index')->with('status', 'Город удалён.');
    }

    public function restore(City $city)
    {
        Gate::authorize('moderate-cities');
        abort_unless($city->trashed(), 404);
        $city->restore();

        return redirect()->route('users.cities', $city->user->username)->with('status', 'Город восстановлен.');
    }

    public function forceDestroy(City $city)
    {
        Gate::authorize('moderate-cities');
        abort_unless($city->trashed(), 404);
        $username = $city->user->username;
        $city->forceDelete();

        if (str_starts_with($city->image_path, 'uploads/')) {
            Storage::disk('public')->delete($city->image_path);
        }

        return redirect()->route('users.cities', $username)->with('status', 'Город удалён окончательно.');
    }
}
