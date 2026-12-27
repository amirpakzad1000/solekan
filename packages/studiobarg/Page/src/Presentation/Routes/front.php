<?php

use Illuminate\Support\Facades\Route;
use Studiobarg\Page\Presentation\Http\Controllers\Front\PageController;

/*
|--------------------------------------------------------------------------
| Page Front Routes
|--------------------------------------------------------------------------
|
| تمام مسیرهای نمایش صفحات در فرانت در این فایل قرار دارند.
|
*/

// Frontend routes
Route::get('/about-us', [PageController::class, 'about'])->name('pages.about');
Route::get('/contact-us', [PageController::class, 'contact'])->name('pages.contact');

// Catch-all route for pages - MUST exclude admin/*, api/*, forms/*, dashboard, logout, login, register, password, consultant, verify-email, profile, portfolios, auth/*, role-permissions paths, and static files
Route::get('/{slug}', [PageController::class, 'show'])
->where('slug', '^(?!admin)(?!api)(?!dashboard)(?!logout)(?!login)(?!register)(?!password)(?!forgot-password)(?!consultant)(?!verify-email)(?!profile)(?!portfolios)(?!auth)(?!vendors)(?!src)(?!front)(?!public)(?!role-permissions)(?!forms\/).*')
->name('pages.show');

