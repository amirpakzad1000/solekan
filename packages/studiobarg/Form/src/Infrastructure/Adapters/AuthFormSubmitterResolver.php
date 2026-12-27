<?php

declare(strict_types=1);

namespace Studiobarg\Form\Infrastructure\Adapters;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Studiobarg\Form\Domain\Ports\FormSubmitterResolverInterface;

final readonly class AuthFormSubmitterResolver implements FormSubmitterResolverInterface
{
    public function __construct(
        private AuthFactory $auth,
    ) {
    }

    public function resolveId(): ?string
    {
        $id = $this->auth->guard()->id();

        return $id !== null ? (string) $id : null;
    }

    public function resolveUser(): ?Authenticatable
    {
        return $this->auth->guard()->user();
    }
}
