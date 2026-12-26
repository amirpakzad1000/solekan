<?php

declare(strict_types=1);

namespace Studiobarg\Media\Domain\Ports;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Hexagonal Output Port for resolving the current media uploader identity.
 */
interface MediaUploaderResolverInterface
{
    public function currentUser(): ?Authenticatable;

    public function currentUserId(): string|int|null;

    public function defaultModelType(): ?string;
}
