<?php

declare(strict_types=1);

namespace Studiobarg\Common\Infrastructure\Traits;

use Illuminate\Support\Facades\Auth;

trait HasCreator
{
    public static function bootHasCreator(): void
    {
        static::creating(function (mixed $model): void {
            if (Auth::check() && empty($model->creator_id)) {
                $model->creator_id = Auth::id();
            }
        });
    }
}
