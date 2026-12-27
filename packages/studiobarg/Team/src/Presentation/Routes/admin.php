<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Team\Presentation\Http\Controllers\Admin\AdminTeamController;

$adminMiddleware = array_values(array_unique(array_merge(
    ['web', 'auth'],
    (array) config('team.admin_middleware', ['web', 'auth']),
)));
$adminMiddleware[] = 'throttle:team-admin';

Route::middleware($adminMiddleware)
    ->prefix('admin/team')
    ->name('admin.team.')
    ->group(function (): void {
        Route::get('/', [AdminTeamController::class, 'index'])->name('index');
        Route::get('/create', [AdminTeamController::class, 'create'])->name('create');
        Route::post('/', [AdminTeamController::class, 'store'])->name('store');

        Route::get('/trash', [AdminTeamController::class, 'trash'])->name('trash');
        Route::post('/{id}/restore', [AdminTeamController::class, 'restore'])->name('restore');
        Route::delete('/{id}/force-delete', [AdminTeamController::class, 'forceDelete'])->name('force-delete');

        Route::get('/{id}/edit', [AdminTeamController::class, 'edit'])->name('edit');
        Route::put('/{id}', [AdminTeamController::class, 'update'])->name('update');
        Route::delete('/{id}', [AdminTeamController::class, 'destroy'])->name('destroy');
    });
