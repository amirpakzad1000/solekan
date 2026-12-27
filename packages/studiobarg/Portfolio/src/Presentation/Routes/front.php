<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Portfolio\Presentation\Http\Controllers\Front\FrontPortfolioController;

Route::get('/portfolios', [FrontPortfolioController::class, 'index'])->name('front.portfolios.index');
Route::get('/portfolios/{portfolio}', [FrontPortfolioController::class, 'show'])->name('front.portfolios.show');
