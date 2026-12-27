<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Domain\Contracts;

use InvalidArgumentException;

/**
 * Open/Closed Principle (OCP) compliant resolver contract for delivery webhook providers.
 */
interface WebhookProviderResolverInterface
{
    /**
     * Dynamically resolves a WebhookProviderInterface strategy by provider name.
     *
     * @param string $provider Provider identifier (e.g., 'mailgun', 'kavenegar', 'sendgrid')
     * @return WebhookProviderInterface
     *
     * @throws InvalidArgumentException if the provider is unsupported or cannot be resolved.
     */
    public function resolve(string $provider): WebhookProviderInterface;
}

