<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Form\Presentation\Http\Controllers\Admin\FormController as AdminFormController;

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
|
| Admin routes for managing forms, fields, and submissions.
|
*/

Route::group([
    'prefix' => config('form.admin_prefix', 'admin/forms'),
    'as' => 'admin.forms.',
    'middleware' => array_values(array_unique(array_merge(['web', 'auth'], (array) config('form.admin_middleware', [])))),
], function () {
    Route::get('/', [AdminFormController::class, 'index'])->name('index');
    Route::get('/create', [AdminFormController::class, 'create'])->name('create');
    Route::post('/', [AdminFormController::class, 'store'])->name('store');
    Route::get('/{form}', [AdminFormController::class, 'show'])->name('show');
    Route::get('/{form}/edit', [AdminFormController::class, 'edit'])->name('edit');
    Route::put('/{form}', [AdminFormController::class, 'update'])->name('update');
    Route::delete('/{form}', [AdminFormController::class, 'destroy'])->name('destroy');

    // Form fields
    Route::post('/{form}/fields', [AdminFormController::class, 'storeField'])->name('fields.store');
    Route::put('/{form}/fields/{field}', [AdminFormController::class, 'updateField'])->name('fields.update');
    Route::delete('/{form}/fields/{field}', [AdminFormController::class, 'destroyField'])->name('fields.destroy');
    Route::get('/{form}/fields/{field}/data', [AdminFormController::class, 'getFieldData'])->name('fields.data');

    // Form submissions
    Route::get('/{form}/submissions', [AdminFormController::class, 'submissions'])->name('submissions');
    Route::get('/{form}/submissions/{submission}', [AdminFormController::class, 'showSubmission'])->name('submissions.show');
    Route::patch('/{form}/submissions/{submission}/toggle-read', [AdminFormController::class, 'toggleSubmissionRead'])->name('submissions.toggle-read');
    Route::delete('/{form}/submissions/{submission}', [AdminFormController::class, 'destroySubmission'])->name('submissions.destroy');
});
