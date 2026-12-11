<?php

use App\Http\Controllers\CityController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/cities');
Route::pattern('city', '[0-9]+');
Route::get('/cities/check-name/{city?}', [CityController::class, 'checkName'])
    ->middleware('auth')->name('cities.check-name');
Route::post('/cities/check-field/{field}/{city?}', [CityController::class, 'checkField'])
    ->whereIn('field', ['name', 'summary', 'description'])->middleware('auth')->name('cities.check-field');
Route::resource('cities', CityController::class)
    ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'auth')
    ->withTrashed(['show']);

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/cities/trash', [CityController::class, 'trash'])->name('cities.trash');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user:username}/cities', [UserController::class, 'cities'])->name('users.cities');
    Route::get('/users/id/{user}/cities', [UserController::class, 'cities'])->whereNumber('user')->name('users.cities.by-id');
    Route::patch('/cities/{city}/restore', [CityController::class, 'restore'])->withTrashed()->name('cities.restore');
    Route::delete('/cities/{city}/force', [CityController::class, 'forceDestroy'])->withTrashed()->name('cities.force');
});

require __DIR__.'/auth.php';
