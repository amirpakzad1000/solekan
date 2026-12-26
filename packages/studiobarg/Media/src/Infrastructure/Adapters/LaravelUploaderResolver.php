<?php

declare(strict_types=1);

namespace Studiobarg\Media\Infrastructure\Adapters;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Studiobarg\Media\Domain\Ports\MediaUploaderResolverInterface;

final class LaravelUploaderResolver implements MediaUploaderResolverInterface
{
    public function currentUser(): ?Authenticatable
    {
        return Auth::user();
    }

    public function currentUserId(): string|int|null
    {
        return Auth::id();
    }

    public function defaultModelType(): ?string
    {
        $user = $this->currentUser();
        if ($user !== null) {
            return get_class($user);
        }

        $configured = config('auth.providers.users.model');

        return is_string($configured) && $configured !== '' ? $configured : null;
    }
}
