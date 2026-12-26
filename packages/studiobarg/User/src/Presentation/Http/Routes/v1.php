<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\User\Presentation\Http\Controllers\Api\V1\AuthController;

$throttle = (string) config('user.api_throttle', '10,1');

Route::prefix('auth')->group(function () use ($throttle) {
    Route::post('/register', [AuthController::class, 'register'])
        ->name('api.v1.auth.register')
        ->middleware("throttle:{$throttle}");

    Route::post('/login', [AuthController::class, 'login'])
        ->name('api.v1.auth.login')
        ->middleware("throttle:{$throttle}");

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
        Route::get('/profile', [AuthController::class, 'profile'])->name('api.v1.auth.profile');
        Route::patch('/profile', [AuthController::class, 'updateProfile'])->name('api.v1.auth.profile.update');
    });
});
