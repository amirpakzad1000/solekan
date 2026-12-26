<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\User\Presentation\Http\Controllers\Auth\EmailVerificationNotificationController;
use Studiobarg\User\Presentation\Http\Controllers\Auth\EmailVerificationPromptController;
use Studiobarg\User\Presentation\Http\Controllers\Auth\LoginController;
use Studiobarg\User\Presentation\Http\Controllers\Auth\NewPasswordController;
use Studiobarg\User\Presentation\Http\Controllers\Auth\PasswordResetController;
use Studiobarg\User\Presentation\Http\Controllers\Auth\PasswordResetLinkController;
use Studiobarg\User\Presentation\Http\Controllers\Auth\RegisterUserController;
use Studiobarg\User\Presentation\Http\Controllers\Auth\UserOtpAuthController;
use Studiobarg\User\Presentation\Http\Controllers\Auth\VerifyEmailController;
use Studiobarg\User\Presentation\Http\Controllers\ProfileController;

Route::middleware('web')->group(function () {
    $guard = (string) config('user.guard', 'web');

    // ----------------------------
    // LOGIN / LOGOUT
    // ----------------------------
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::get('/login/form', [LoginController::class, 'showLoginForm'])->name('login.form');
    Route::post('/login', [LoginController::class, 'login'])->name('login.store')->middleware('throttle:10,1');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // OTP Login
    Route::prefix('login/otp')->name('login.otp.')->group(function () {
        Route::get('/', [LoginController::class, 'showOtpLoginForm'])->name('index');
        Route::get('/form', [LoginController::class, 'showOtpLoginForm'])->name('form');
        Route::post('/send', [LoginController::class, 'sendOtpForLogin'])->name('send')->middleware('throttle:5,1');
        Route::get('/verify', [LoginController::class, 'showOtpVerifyForm'])->name('verify');
        Route::get('/verify/form', [LoginController::class, 'showOtpVerifyForm'])->name('verify.form');
        Route::post('/verify', [LoginController::class, 'verifyOtpAndLogin'])->name('verify.store')->middleware('throttle:5,1');
    });

    // Legacy OTP Login
    Route::prefix('login/legacy')->name('legacy.otp.')->group(function () {
        Route::post('/send', [UserOtpAuthController::class, 'sendLoginOtp'])->name('send')->middleware('throttle:5,1');
        Route::get('/verify', [UserOtpAuthController::class, 'showLoginVerifyForm'])->name('verify.form');
        Route::post('/verify', [UserOtpAuthController::class, 'verifyLoginOtp'])->name('verify.store')->middleware('throttle:5,1');
    });

    // ----------------------------
    // REGISTRATION
    // ----------------------------
    Route::get('/register', [RegisterUserController::class, 'showRegisterForm'])->name('register');
    Route::get('/register/form', [RegisterUserController::class, 'showRegisterForm'])->name('register.form');
    Route::post('/register', [RegisterUserController::class, 'registerByEmail'])->name('register.store')->middleware('throttle:10,1');
    Route::post('/register/email', [RegisterUserController::class, 'registerByEmail'])->name('register.email')->middleware('throttle:10,1');
    Route::post('/register/username', [RegisterUserController::class, 'registerByUsername'])->name('register.username')->middleware('throttle:10,1');

    // Mobile Registration
    Route::prefix('register/mobile')->name('register.mobile.')->group(function () {
        Route::get('/', [RegisterUserController::class, 'showMobileRegisterForm'])->name('index');
        Route::get('/form', [RegisterUserController::class, 'showMobileRegisterForm'])->name('form');
        Route::post('/send-otp', [RegisterUserController::class, 'sendOtpForRegister'])->name('send-otp')->middleware('throttle:5,1');
        Route::post('/send', [RegisterUserController::class, 'sendOtpForRegister'])->name('send')->middleware('throttle:5,1');
        Route::get('/verify', [RegisterUserController::class, 'showMobileVerifyForm'])->name('verify');
        Route::get('/verify/form', [RegisterUserController::class, 'showMobileVerifyForm'])->name('verify.form');
        Route::post('/verify', [RegisterUserController::class, 'verifyOtpAndRegister'])->name('verify.store')->middleware('throttle:5,1');
    });

    // ----------------------------
    // PASSWORD RESET
    // ----------------------------
    Route::get('/forgot-password', [PasswordResetController::class, 'showResetForm'])->name('password.request');

    Route::prefix('password/reset')->name('password.reset.')->group(function () {
        Route::get('/', [PasswordResetController::class, 'showResetForm'])->name('index');
        Route::get('/form', [PasswordResetController::class, 'showResetForm'])->name('form');
        Route::post('/send-otp', [PasswordResetController::class, 'sendOtpForReset'])->name('send-otp')->middleware('throttle:5,1');
        Route::post('/send', [PasswordResetController::class, 'sendOtpForReset'])->name('send')->middleware('throttle:5,1');
        Route::post('/resend-otp', [PasswordResetController::class, 'resendOtp'])->name('resend')->middleware('throttle:5,1');
        Route::get('/verify', [PasswordResetController::class, 'showOtpVerifyForm'])->name('verify');
        Route::get('/verify/form', [PasswordResetController::class, 'showOtpVerifyForm'])->name('verify.form');
        Route::post('/verify', [PasswordResetController::class, 'verifyOtpAndReset'])->name('verify.store')->middleware('throttle:5,1');
    });

    // Legacy email code password reset (state-changing endpoints restricted to POST)
    Route::post('/password/reset/send-verify-code', [PasswordResetLinkController::class, 'sendVerifyCodeEmail'])
        ->name('password.send.verify.code')
        ->middleware('throttle:5,1');
    Route::post('/password/reset/send-code-email', [PasswordResetLinkController::class, 'sendVerifyCodeEmail'])
        ->name('password.sendVerifyCodeEmail')
        ->middleware('throttle:5,1');
    Route::post('/password/reset/check-verify-code', [PasswordResetLinkController::class, 'checkVerifyCode'])
        ->name('password.check.verify.code')
        ->middleware('throttle:5,1');
    Route::post('/password/reset/check-verify-code-alias', [PasswordResetLinkController::class, 'checkVerifyCode'])
        ->name('password.checkVerifyCode')
        ->middleware('throttle:5,1');

    // ----------------------------
    // AUTHENTICATED ROUTES
    // ----------------------------
    Route::middleware("auth:{$guard}")->group(function () {
        Route::get('/panel/dashboard', function () {
            return response('Dashboard', 200);
        })->name('user.panel.dashboard');

        Route::get('/password/change', [NewPasswordController::class, 'showResetForm'])->name('password.change.form');
        Route::post('/password/change', [NewPasswordController::class, 'reset'])->name('password.change')->middleware('throttle:5,1');

        Route::get('/verify-email', EmailVerificationPromptController::class)->name('verification.notice');
        Route::post('/verify-email', [VerifyEmailController::class, 'verify'])->name('verification.verify')->middleware('throttle:10,1');
        Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
            ->name('verification.send')
            ->middleware('throttle:5,1');

        Route::prefix('profile')->name('profile.')->group(function () {
            Route::get('/', [ProfileController::class, 'edit'])->name('edit');
            Route::post('/', [ProfileController::class, 'update'])->name('update');
            Route::delete('/', [ProfileController::class, 'destroy'])->name('destroy');
            Route::post('/upload', [ProfileController::class, 'upload'])->name('upload');
        });
    });
});
