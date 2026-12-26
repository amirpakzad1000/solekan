<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Article\Presentation\Http\Controllers\Admin\ArticleController;
use Studiobarg\Article\Presentation\Http\Controllers\Admin\ArticleHealthController;
use Studiobarg\Article\Presentation\Http\Controllers\Admin\ArticleEditorialController;
use Studiobarg\Article\Presentation\Http\Controllers\Admin\ArticleWorkflowController;
use Studiobarg\Article\Presentation\Http\Controllers\Admin\TagController;

Route::prefix('admin')->name('admin.')->middleware(['web', 'auth', 'admin'])->group(function () {

    Route::post('articles/tags/quick-store', [TagController::class, 'quickStore'])->name('articles.tags.quick-store');
    Route::resource('articles/tags', TagController::class)->names('articles.tags');

    // Additional Article Routes (must be before resource routes to avoid conflicts)
    Route::prefix('articles')->name('articles.')->group(function () {
        // Saved content health (read-only, before the resource parameter route)
        Route::get('health', [ArticleHealthController::class, 'index'])->name('health.index');
        Route::get('{article}/health', [ArticleHealthController::class, 'show'])->name('health.show');

        Route::get('workflow', [ArticleWorkflowController::class, 'index'])->name('workflow.index');
        Route::get('{article}/workflow', [ArticleWorkflowController::class, 'show'])->name('workflow.show');
        Route::patch('{article}/workflow', [ArticleWorkflowController::class, 'transition'])->name('workflow.transition');
        Route::patch('{article}/workflow/translation', [ArticleWorkflowController::class, 'translation'])->name('workflow.translation');
        Route::post('{article}/workflow/revisions/{revision}/restore', [ArticleWorkflowController::class, 'restore'])->name('workflow.restore');

        Route::get('{article}/editorial/{locale}/faqs', [ArticleEditorialController::class, 'faqs'])->where('locale', 'fa|en')->name('editorial.faqs');
        Route::put('{article}/editorial/{locale}/faqs', [ArticleEditorialController::class, 'saveFaqs'])->where('locale', 'fa|en')->name('editorial.faqs.save');
        Route::get('{article}/editorial/{locale}/live', [ArticleEditorialController::class, 'live'])->where('locale', 'fa|en')->name('editorial.live');
        Route::put('{article}/editorial/{locale}/live', [ArticleEditorialController::class, 'saveLive'])->where('locale', 'fa|en')->name('editorial.live.save');
        Route::patch('{article}/editorial/{locale}/live', [ArticleEditorialController::class, 'transition'])->where('locale', 'fa|en')->name('editorial.live.transition');

        // Trash Management
        Route::get('trash', [ArticleController::class, 'trash'])->name('trash');
        Route::post('{id}/restore', [ArticleController::class, 'restore'])->name('restore');
        Route::delete('{id}/force-delete', [ArticleController::class, 'forceDelete'])->name('force-delete');
        
        // Status Management
        Route::patch('{article}/toggle-status', [ArticleController::class, 'toggleStatus'])->name('toggle-status');
        Route::patch('{article}/update-status', [ArticleController::class, 'updateStatus'])->name('update-status');
        
        // Image Upload for TinyMCE
        Route::post('upload-image', [ArticleController::class, 'uploadImage'])->name('upload-image');
    });
    
    // Article Management Routes (resource routes must come after specific routes)
    Route::resource('articles', ArticleController::class);
});
