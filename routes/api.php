<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\DistrictController;
use App\Http\Controllers\Api\ProvinceController;
use Illuminate\Support\Facades\Route;

// Autentikasi
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('refresh', [AuthController::class, 'refresh']);

    Route::middleware('auth:api')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

// Province: wajib login, hanya admin boleh menulis
Route::middleware('auth:api')->group(function () {
    Route::apiResource('provinces', ProvinceController::class)->only(['index', 'show']);
    Route::apiResource('provinces', ProvinceController::class)->except(['index', 'show'])
        ->middleware('can:manage-provinces');
});

// City dan District: bawaan Tugas 1 & 2 (proteksi JWT menyusul di Tugas 3)
Route::apiResource('cities', CityController::class);
Route::get('provinces/{province}/cities', [CityController::class, 'byProvince']);
Route::apiResource('districts', DistrictController::class);
Route::get('cities/{city}/districts', [DistrictController::class, 'byCity']);
