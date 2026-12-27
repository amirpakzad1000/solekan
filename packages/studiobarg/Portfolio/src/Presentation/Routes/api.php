<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studiobarg\Common\Application\Bus\CommandBusInterface;
use Studiobarg\Portfolio\Application\Queries\GetActivePortfoliosQuery;

Route::prefix('api/portfolios')
    ->middleware('api')
    ->group(function () {
        Route::get('/', function () {
            $bus = app(CommandBusInterface::class);
            $page = (int) request()->input('page', 1);
            $portfolios = $bus->dispatch(
                new GetActivePortfoliosQuery(page: $page)
            );

            return response()->json($portfolios);
        })->name('api.portfolios.index');
    });
