<?php

use Illuminate\Support\Facades\Route;
use Studiobarg\Article\Presentation\Http\Controllers\Front\ArticleController;
use Studiobarg\Article\Presentation\Http\Controllers\Front\TagController;

// Article read data is cached by ArticleCacheManager. Do not share full guest HTML
// containing comment forms/session CSRF tokens or stale unpublished content.
Route::middleware(['web'])->prefix('articles')->name('articles.')->group(function () {
    // Feed routes first so they are not matched by {article:slug}
    Route::get('rss.xml', [ArticleController::class, 'rss'])->name('rss');
    Route::get('sitemap.xml', [ArticleController::class, 'sitemap'])->name('sitemap');

    Route::get('/', [ArticleController::class, 'index'])->name('index');
    Route::get('search', [ArticleController::class, 'search'])->name('search');
    Route::get('author', [ArticleController::class, 'author'])->name('author');
    Route::get('category/{category}', [ArticleController::class, 'category'])->name('category');
    Route::get('archive/{year}/{month?}', [ArticleController::class, 'archive'])->name('archive')->where(['year' => '[0-9]{4}', 'month' => '[0-9]{1,2}']);
    Route::get('tag/{tag}', [TagController::class, 'show'])->name('tag.show');
    // Standard clean localized article show route (e.g. /{locale}/articles/{slug})
    Route::get('{article}', [ArticleController::class, 'show'])->name('show');
});
