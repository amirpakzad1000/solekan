<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Article\Presentation\Http\Controllers\Api\ArticleController;
use Studiobarg\Article\Presentation\Http\Middleware\VerifyArticleApiToken;

/*
 *--------------------------------------------------------------------------
 * Article API Routes
 *--------------------------------------------------------------------------
 *
 * RESTful API endpoints for Article module.
 * Routes are registered with both /api/v1/articles and /v1/articles prefix.
 *
 */

$registerEndpoints = static function () {
    // Public read endpoints
    Route::get('/', [ArticleController::class, 'index'])->name('index');
    Route::get('search', [ArticleController::class, 'search'])->name('search');
    Route::get('popular', [ArticleController::class, 'popular'])->name('popular');
    Route::get('latest', [ArticleController::class, 'latest'])->name('latest');
    Route::get('category/{categoryId}', [ArticleController::class, 'byCategory'])->name('by-category');
    Route::get('{article}/related', [ArticleController::class, 'related'])->name('related');
    Route::get('{slug}', [ArticleController::class, 'show'])->name('show');

    // Secure Automation & Integration endpoint (e.g. n8n, CMS) with timing-safe token auth & rate limiting
    $rateLimit = (string) config('article.api_rate_limit', '60,1');
    Route::post('/', [ArticleController::class, 'store'])
        ->middleware(["throttle:{$rateLimit}", VerifyArticleApiToken::class])
        ->name('store');
};

Route::prefix('api/v1/articles')->name('api.articles.')->middleware('api')->group($registerEndpoints);
Route::prefix('v1/articles')->name('api.articles.legacy.')->middleware('api')->group($registerEndpoints);
