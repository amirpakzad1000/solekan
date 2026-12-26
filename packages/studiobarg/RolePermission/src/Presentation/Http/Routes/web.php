<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\RolePermission\Presentation\Http\Controllers\RolePermissionsController;

Route::resource('role-permissions', RolePermissionsController::class)->only(['index', 'store', 'edit', 'update', 'destroy']);
