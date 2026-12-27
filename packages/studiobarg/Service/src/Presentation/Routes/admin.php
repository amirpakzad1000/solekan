<?php

use Illuminate\Support\Facades\Route;

use Studiobarg\Service\Presentation\Http\Controllers\Admin\AdminServiceController;
use Studiobarg\Service\Presentation\Http\Controllers\Admin\ServiceSectionController;

// use Modules\Service\Presentation\Http\Controllers\Public\PublicServiceController;

// روت‌های پنل مدیریت (نیاز به احراز هویت)
Route::middleware(array_values(array_unique(array_merge(['web', 'auth'], (array) config('service.admin_middleware', [])))))
    ->prefix('admin/services')
    ->name('admin.services.')
    ->group(function () {
        // Main CRUD routes
        Route::get('/', [AdminServiceController::class, 'index'])->name('index');
        Route::get('/create', [AdminServiceController::class, 'create'])->name('create');
        Route::post('/', [AdminServiceController::class, 'store'])->name('store');

        // Trash management routes (must be before model binding routes)
        Route::get('/trash', [AdminServiceController::class, 'trash'])->name('trash');
        Route::post('/{id}/restore', [AdminServiceController::class, 'restore'])->name('restore');
        Route::delete('/{id}/force-delete', [AdminServiceController::class, 'forceDelete'])->name('force-delete');

        // Model binding routes
        Route::get('/{service}', [AdminServiceController::class, 'show'])->name('show');
        Route::get('/{service}/edit_service', [AdminServiceController::class, 'edit'])->name('edit');
        Route::put('/{service}', [AdminServiceController::class, 'update'])->name('update');
        Route::delete('/{service}', [AdminServiceController::class, 'destroy'])->name('destroy');

        // Media management routes
        Route::get('/{service}/media', [AdminServiceController::class, 'mediaIndex'])->name('media.index');
        Route::post('/{service}/media', [AdminServiceController::class, 'mediaStore'])->name('media.store');
        Route::delete('/{service}/media/{mediaId}', [AdminServiceController::class, 'mediaDestroy'])->name('media.destroy');

        // Sections management routes
        Route::post('/{service}/sections', [ServiceSectionController::class, 'store'])->name('sections.store');
        Route::put('/{service}/sections/{section}', [ServiceSectionController::class, 'update'])->name('sections.update');
        Route::delete('/{service}/sections/{section}', [ServiceSectionController::class, 'destroy'])->name('sections.destroy');
    });
