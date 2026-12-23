<?php

use App\Http\Controllers\Api\LoginController;
use App\Http\Controllers\Api\TripController;
use App\Models\User;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Support\Facades\Route;

// Todos os endereços deste arquivo começam com /api.
Route::name('api.')->group(function () {
    Route::post('login', [LoginController::class, 'store'])->name('login');

    Route::middleware(['auth:sanctum', Authorize::using('useApi', User::class)])->group(function () {
        Route::get('trips', [TripController::class, 'index'])->name('trips.index');
    });
});
