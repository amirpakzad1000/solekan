<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\User\Presentation\Http\Controllers\Admin\UserController;

$adminMiddleware = (array) config('user.admin_middleware', ['web', 'auth', 'admin']);

Route::middleware($adminMiddleware)
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Specific profile/photo routes must be registered before resource wildcard `/users/{user}`
        Route::get('/users/profile', [UserController::class, 'profile'])->name('users.profile');
        Route::post('/users/profile', [UserController::class, 'updateProfile'])->name('users.profile.update');
        Route::patch('/users/photo', [UserController::class, 'userPhoto'])->name('users.photo');

        Route::resource('/users', UserController::class);

        Route::post('/users/{user}/add/role', [UserController::class, 'addRole'])->name('users.addRole');
        Route::delete('/users/{user}/remove/{role}/role', [UserController::class, 'removeRole'])->name('users.removeRole');
        Route::patch('/users/{user}/manualVerify', [UserController::class, 'manualVerify'])->name('users.manualVerify');
    });
