<?php

use Illuminate\Support\Facades\Route;
use Studiobarg\Page\Presentation\Http\Controllers\Admin\PageController;

Route::get('/', [PageController::class, 'index'])->name('index');
Route::get('/create', [PageController::class, 'create'])->name('create');
Route::post('/', [PageController::class, 'store'])->name('store');

// Routes with ID parameter (ULID)
Route::get('/{id}', [PageController::class, 'show'])->name('show');
Route::get('/{id}/edit', [PageController::class, 'edit'])->name('edit');
Route::match(['put', 'patch'], '/{id}', [PageController::class, 'update'])->name('update');
Route::delete('/{id}', [PageController::class, 'destroy'])->name('destroy');
