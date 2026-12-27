<?php

namespace App\Providers;

use App\Support\IdentitySchema;
use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(MigrationsStarted::class, static function (MigrationsStarted $event): void {
            if ($event->method === 'up') {
                IdentitySchema::assertCompatible();
            }
        });
    }
}
