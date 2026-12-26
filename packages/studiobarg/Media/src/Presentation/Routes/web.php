<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Media\Presentation\Http\Controllers\AdminMediaController;
use Studiobarg\Media\Presentation\Http\Controllers\UploadController;

$apiMiddleware = array_values(array_unique(array_merge(['web', 'auth'], (array) config('media.api_middleware', []))));
$adminMiddleware = array_values(array_unique(array_merge(['web', 'auth'], (array) config('media.admin_middleware', []))));

// API routes for media (e.g. TinyMCE, other modules, media-selector component, modern SPA/Vue/React frontends)
if (config('media.api_routes_enabled', false)) {
    Route::prefix('api/media')->middleware($apiMiddleware)->group(function () {
        Route::get('/', [AdminMediaController::class, 'apiIndex'])->name('api.media.index');
        Route::post('/', [AdminMediaController::class, 'store'])->middleware('throttle:media-upload')->name('api.media.store');
        Route::post('/upload', [UploadController::class, 'upload'])->middleware('throttle:media-upload')->name('api.media.upload');
        Route::post('/chunk', [UploadController::class, 'uploadChunk'])->middleware('throttle:media-upload')->name('api.media.chunk');
        Route::get('/chunk/{uploadId}', [UploadController::class, 'chunkStatus'])->name('api.media.chunk.status');
        Route::delete('/chunk/{uploadId}', [UploadController::class, 'cancelChunk'])->name('api.media.chunk.cancel');
        Route::get('/{id}', [AdminMediaController::class, 'show'])->name('api.media.show');
        Route::put('/{id}', [AdminMediaController::class, 'apiUpdate'])->name('api.media.update');
        Route::delete('/{id}', [AdminMediaController::class, 'apiDestroy'])->name('api.media.destroy');
        Route::post('/{id}/replace', [AdminMediaController::class, 'replace'])->middleware('throttle:media-upload')->name('api.media.replace');
        Route::get('/collection/{collection}', [AdminMediaController::class, 'getByCollection'])->name('api.media.by-collection');
        Route::post('/reorder', [AdminMediaController::class, 'reorder'])->name('api.media.reorder');
        Route::post('/bulk-delete', [AdminMediaController::class, 'apiBulkDestroy'])->name('api.media.bulk-destroy');
    });
}

// Admin gallery: HTML pages + PATCH/DELETE/bulk-delete
if (config('media.admin_routes_enabled', false)) {
    Route::prefix('admin/media')->middleware($adminMiddleware)->name('admin.media.')->group(function () {
        Route::get('/', [AdminMediaController::class, 'index'])->name('index');
        Route::post('/', [AdminMediaController::class, 'store'])->middleware('throttle:media-upload')->name('store');
        Route::get('/upload', [UploadController::class, 'index'])->name('upload');
        Route::post('/upload', [AdminMediaController::class, 'store'])->middleware('throttle:media-upload')->name('upload.store');
        Route::post('/chunk', [UploadController::class, 'uploadChunk'])->middleware('throttle:media-upload')->name('chunk');
        Route::get('/chunk/{uploadId}', [UploadController::class, 'chunkStatus'])->name('chunk.status');
        Route::delete('/chunk/{uploadId}', [UploadController::class, 'cancelChunk'])->name('chunk.cancel');
        Route::post('/bulk-delete', [AdminMediaController::class, 'bulkDestroy'])->name('bulk-destroy');
        Route::post('/regenerate-conversions', [AdminMediaController::class, 'bulkRegenerateConversions'])->name('bulk-regenerate-conversions');
        Route::patch('/{media}', [AdminMediaController::class, 'update'])->name('update')->can('update', 'media');
        Route::delete('/{media}', [AdminMediaController::class, 'destroy'])->name('destroy')->can('delete', 'media');
        Route::post('/{media}/replace', [AdminMediaController::class, 'replace'])->middleware('throttle:media-upload')->name('replace')->can('update', 'media');
        Route::post('/{media}/regenerate-conversions', [AdminMediaController::class, 'regenerateConversions'])->name('regenerate-conversions')->can('update', 'media');
    });
}
