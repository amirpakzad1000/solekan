<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Form\Presentation\Http\Controllers\FormController;

/*
|--------------------------------------------------------------------------
| Form public routes under {locale}
|--------------------------------------------------------------------------
*/

Route::get('/forms/{slug}', [FormController::class, 'show'])->name('forms.show');
Route::post('/forms/{slug}', [FormController::class, 'submit'])
    ->middleware('throttle:form-submit')
    ->name('forms.submit');
