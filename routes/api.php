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

// Province, City, District: wajib login
Route::middleware('auth:api')->group(function () {
    // Semua user yang login boleh membaca
    Route::apiResource('provinces', ProvinceController::class)->only(['index', 'show']);
    Route::apiResource('cities', CityController::class)->only(['index', 'show']);
    Route::apiResource('districts', DistrictController::class)->only(['index', 'show']);
    Route::get('provinces/{province}/cities', [CityController::class, 'byProvince']);
    Route::get('cities/{city}/districts', [DistrictController::class, 'byCity']);

    // Hanya admin yang boleh menulis province
    Route::apiResource('provinces', ProvinceController::class)->except(['index', 'show'])
        ->middleware('can:manage-provinces');

    // Admin dan operator boleh menulis city dan district
    Route::middleware('can:manage-regions')->group(function () {
        Route::apiResource('cities', CityController::class)->except(['index', 'show']);
        Route::apiResource('districts', DistrictController::class)->except(['index', 'show']);
    });

    // Hanya admin yang boleh memulihkan data yang terhapus
    Route::post('cities/{id}/restore', [CityController::class, 'restore'])
        ->middleware('can:restore-regions');
    Route::post('districts/{id}/restore', [DistrictController::class, 'restore'])
        ->middleware('can:restore-regions');
});
