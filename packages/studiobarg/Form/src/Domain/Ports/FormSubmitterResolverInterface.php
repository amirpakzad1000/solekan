<?php

declare(strict_types=1);

namespace Studiobarg\Form\Domain\Ports;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Port for resolving the optional authenticated submitter without coupling to UserModel.
 */
interface FormSubmitterResolverInterface
{
    public function resolveId(): ?string;

    public function resolveUser(): ?Authenticatable;
}
