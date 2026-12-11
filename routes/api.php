<?php

use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\CommentController;
use Illuminate\Support\Facades\Route;

Route::pattern('city', '[0-9]+');
Route::pattern('comment', '[0-9]+');

Route::middleware('auth:api')->group(function () {
    Route::apiResource('cities', CityController::class)
        ->only(['index', 'show', 'store', 'update'])->names('api.cities');
    Route::apiResource('comments', CommentController::class)
        ->only(['index', 'show', 'store', 'update'])->names('api.comments');
});
