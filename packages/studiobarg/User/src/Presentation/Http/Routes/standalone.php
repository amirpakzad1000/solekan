<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\User\Presentation\Http\Controllers\Auth\EmailVerificationNotificationController;
use Studiobarg\User\Presentation\Http\Controllers\Auth\EmailVerificationPromptController;
use Studiobarg\User\Presentation\Http\Controllers\Auth\LoginController;
use Studiobarg\User\Presentation\Http\Controllers\Auth\RegisterUserController;
use Studiobarg\User\Presentation\Http\Controllers\Auth\StandalonePasswordResetController;
use Studiobarg\User\Presentation\Http\Controllers\Auth\VerifyEmailController;

$guard = (string) config('user.guard', 'web');

Route::middleware('web')->group(function () use ($guard) {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/register', [RegisterUserController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [RegisterUserController::class, 'registerByEmail'])->middleware('throttle:10,1')->name('register.store');
    Route::middleware("guest:{$guard}")->group(function () {
        Route::get('/forgot-password', [StandalonePasswordResetController::class, 'requestForm'])->name('password.request');
        Route::post('/forgot-password', [StandalonePasswordResetController::class, 'send'])->middleware('throttle:5,1')->name('password.email');
        Route::get('/reset-password/{token}', [StandalonePasswordResetController::class, 'resetForm'])->name('password.reset');
        Route::post('/reset-password', [StandalonePasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
    });
    Route::middleware("auth:{$guard}")->group(function () {
        Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
        Route::get('/verify-email', EmailVerificationPromptController::class)->name('verification.notice');
        Route::get('/verify-email/{id}/{hash}', VerifyEmailController::class)->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
        Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])->middleware('throttle:5,1')->name('verification.send');
        Route::view('/panel/dashboard', 'User::standalone.dashboard')->middleware('verified')->name('user.panel.dashboard');
    });
});
