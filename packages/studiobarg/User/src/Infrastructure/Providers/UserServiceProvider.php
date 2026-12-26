<?php

declare(strict_types=1);

namespace Studiobarg\User\Infrastructure\Providers;

use Studiobarg\User\Providers\UserServiceProvider as BaseUserServiceProvider;

/**
 * Backward compatibility alias for UserServiceProvider
 *
 * @deprecated Use Studiobarg\User\Providers\UserServiceProvider instead.
 */
class UserServiceProvider extends BaseUserServiceProvider
{
}
