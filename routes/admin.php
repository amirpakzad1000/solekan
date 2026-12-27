<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\ProfileSettingsController;
use App\Http\Middleware\ProtectManagedAccount;
use Illuminate\Support\Facades\Route;
use Studiobarg\User\Presentation\Http\Controllers\Admin\UserController;
use Studiobarg\User\Presentation\Http\Controllers\Auth\PasswordController;

Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'verified', 'can:solekan.admin'])
    ->group(function (): void {
        Route::view('/dashboard', 'admin.dashboard')->name('dashboard');

        // Profile actions are intentionally separate from administrative mutations.
        Route::get('/users/profile', [UserController::class, 'profile'])->name('users.profile');
        Route::post('/users/profile', [ProfileSettingsController::class, 'update'])->name('users.profile.update');
        Route::patch('/users/photo', [ProfileSettingsController::class, 'photo'])->name('users.photo');
        Route::put('/users/profile/password', [PasswordController::class, 'update'])->name('users.profile.password');

        // Only the existing owner role can manage other users at this stage.
        Route::middleware(['can:solekan.users', ProtectManagedAccount::class])->group(function (): void {
            Route::resource('users', UserController::class)->except('show');
            Route::patch('/users/{user}/manualVerify', [UserController::class, 'manualVerify'])->name('users.manualVerify');
        });
    });
