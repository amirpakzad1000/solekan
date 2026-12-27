<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Form\Presentation\Http\Controllers\FormController;

/*
|--------------------------------------------------------------------------
| Form legacy routes
|--------------------------------------------------------------------------
*/

Route::group(['prefix' => 'forms'], function () {
    Route::get('/{slug}', function (string $slug) {
        $locale = app()->getLocale() ?: config('form.base_locale', config('app.locale', 'en'));

        return redirect()->route('forms.show', ['locale' => $locale, 'slug' => $slug], 301);
    });
    Route::post('/{slug}', [FormController::class, 'submit'])
        ->middleware('throttle:form-submit');
});
