<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Portfolio\Presentation\Http\Controllers\Admin\PortfolioController;
use Studiobarg\Portfolio\Presentation\Http\Controllers\Admin\PortfolioSectionController;

Route::prefix('admin/portfolios')
    ->middleware(array_values(array_unique(array_merge(['web', 'auth'], (array) config('portfolio.admin_middleware', [])))))
    ->name('admin.portfolios.')
    ->group(function () {
        // Portfolio CRUD routes
        Route::get('/', [PortfolioController::class, 'index'])->name('index');
        Route::get('/create', [PortfolioController::class, 'create'])->name('create');
        Route::post('/', [PortfolioController::class, 'store'])->name('store');

        // Trash management (must be before model binding routes)
        Route::get('/trash', [PortfolioController::class, 'trash'])->name('trash');
        Route::put('/{portfolio}/restore', [PortfolioController::class, 'restore'])->name('restore');
        Route::delete('/{portfolio}/force-delete', [PortfolioController::class, 'forceDelete'])->name('force-delete');

        // Status management
        Route::patch('/{portfolio}/toggle-status', [PortfolioController::class, 'toggleStatus'])->name('toggle-status');

        // Model binding routes
        Route::get('/{portfolio}/edit', [PortfolioController::class, 'edit'])->name('edit');
        Route::put('/{portfolio}', [PortfolioController::class, 'update'])->name('update');
        Route::delete('/{portfolio}', [PortfolioController::class, 'destroy'])->name('destroy');

        // Section management routes
        Route::post('/{portfolio}/sections', [PortfolioSectionController::class, 'store'])->name('sections.store');
        Route::put('/{portfolio}/sections/{section}', [PortfolioSectionController::class, 'update'])->name('sections.update');
        Route::delete('/{portfolio}/sections/{section}', [PortfolioSectionController::class, 'destroy'])->name('sections.destroy');
        Route::post('/{portfolio}/sections/reorder', [PortfolioSectionController::class, 'reorder'])->name('sections.reorder');
    });
