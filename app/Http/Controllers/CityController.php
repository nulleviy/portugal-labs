<?php

namespace App\Http\Controllers;

use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CityController extends Controller
{
    public function index()
    {
        $cities = City::with('user')->orderBy('id')->get();

        return view('cities.index', ['cities' => $cities, 'title' => 'Города Португалии']);
    }

    public function create()
    {
        Gate::authorize('create-city');

        return view('cities.form', ['city' => new City]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create-city');

        $data = $this->validateCity($request);
        $data['image_path'] = $this->saveImage($request->file('image'));
        unset($data['image']);

        try {
            $city = City::create($data);
        } catch (\Throwable $error) {
            Storage::disk('public')->delete($data['image_path']);
            throw $error;
        }

        return redirect()->route('cities.show', $city)->with('status', 'Город добавлен.');
    }

    public function show(City $city)
    {
        abort_if($city->trashed() && Gate::denies('moderate-cities'), 404);

        $city->load(['user', 'comments' => function ($query) {
            $query->with('user')->latest()->orderByDesc('id');
        }]);
        $friendIds = auth()->user()?->friends()->pluck('users.id') ?? collect();

        return view('cities.show', compact('city', 'friendIds'));
    }

    public function edit(City $city)
    {
        Gate::authorize('manage-city', $city);

        return view('cities.form', compact('city'));
    }

    public function update(Request $request, City $city)
    {
        Gate::authorize('manage-city', $city);

        $data = $this->validateCity($request, editing: true);
        $oldImage = $city->image_path;
        $newImage = null;

        if ($request->hasFile('image')) {
            $newImage = $this->saveImage($request->file('image'));
            $data['image_path'] = $newImage;
        }
        unset($data['image']);

        try {
            $city->update($data);
        } catch (\Throwable $error) {
            if ($newImage) {
                Storage::disk('public')->delete($newImage);
            }
            throw $error;
        }

        if ($newImage && str_starts_with($oldImage, 'uploads/')) {
            Storage::disk('public')->delete($oldImage);
        }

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

    private function validateCity(Request $request, bool $editing = false): array
    {
        $imageRequired = $editing ? 'nullable' : 'required';

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'summary' => ['required', 'string', 'max:240'],
            'description' => ['required', 'string', 'max:5000'],
            'image' => [$imageRequired, 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120',
                'dimensions:max_width=4096,max_height=4096'],
        ]);
    }

    private function saveImage(UploadedFile $file): string
    {
        $image = @imagecreatefromstring($file->getContent());

        if (!$image) {
            throw ValidationException::withMessages(['image' => 'Не удалось прочитать изображение.']);
        }

        // Обрезаем по центру до пропорции карточки 16:10.
        $width = imagesx($image);
        $height = imagesy($image);
        $cropWidth = min($width, (int) round($height * 16 / 10));
        $cropHeight = min($height, (int) round($width * 10 / 16));
        $left = intdiv($width - $cropWidth, 2);
        $top = intdiv($height - $cropHeight, 2);

        $result = imagecreatetruecolor(960, 600);
        imagefill($result, 0, 0, imagecolorallocate($result, 255, 255, 255));
        imagecopyresampled($result, $image, 0, 0, $left, $top, 960, 600, $cropWidth, $cropHeight);

        $path = 'uploads/'.Str::uuid().'.jpg';
        $disk = Storage::disk('public');
        if (!$disk->exists('uploads')) {
            $disk->makeDirectory('uploads');
        }

        abort_unless(imagejpeg($result, $disk->path($path), 85), 500, 'Не удалось сохранить изображение.');

        return $path;
    }
}
