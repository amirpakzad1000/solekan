<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Category\Presentation\Http\Controllers\Admin\CategoryController;

$middleware = array_merge(['web', 'auth'], (array) config('category.admin_middleware', []));
$middleware[] = 'throttle:category-admin';

Route::middleware(array_values(array_unique($middleware)))
    ->prefix((string) config('category.route_prefix', 'admin/category'))
    ->name((string) config('category.route_name_prefix', 'admin.category.'))
    ->group(function (): void {
        Route::get('/', [CategoryController::class, 'index'])->name('index');
        Route::get('/create', [CategoryController::class, 'create'])->name('create');
        Route::post('/', [CategoryController::class, 'store'])->name('store');
        Route::get('/{category}/edit', [CategoryController::class, 'edit'])->name('edit');
        Route::put('/{category}', [CategoryController::class, 'update'])->name('update');
        Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('destroy');
    });
