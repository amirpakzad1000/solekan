<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Webhooks;

use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Studiobarg\Notification\Domain\Contracts\WebhookProviderInterface;
use Studiobarg\Notification\Domain\Contracts\WebhookProviderResolverInterface;
use Throwable;
use Traversable;

/**
 * WebhookProviderResolver
 *
 * Strictly adheres to the Open/Closed Principle (OCP).
 * Resolves strategies dynamically via:
 * 1. Runtime registration via ->register($name, $strategy)
 * 2. IoC container named bindings ("notification.webhook.{provider}")
 * 3. Configuration mapping ("notification.webhooks.{provider}")
 * 4. IoC container tagged services ("notification.webhook_providers")
 *
 * New webhook providers (SendGrid, Twilio, Raygan, etc.) can be introduced
 * by external packages without modifying a single line of this class.
 */
final class WebhookProviderResolver implements WebhookProviderResolverInterface
{
    /** @var array<string, WebhookProviderInterface> */
    private array $resolved = [];

    /** @var array<string, WebhookProviderInterface|class-string<WebhookProviderInterface>> */
    private array $registered = [];

    /**
     * @param Container|null $container
     * @param iterable<WebhookProviderInterface>|null $providers
     * @param LoggerInterface|null $logger
     */
    public function __construct(
        private readonly ?Container $container = null,
        ?iterable $providers = null,
        private readonly ?LoggerInterface $logger = null,
    ) {
        if ($providers !== null) {
            $list = $providers instanceof Traversable
                ? iterator_to_array($providers)
                : (is_array($providers) ? $providers : []);

            foreach ($list as $strategy) {
                if ($strategy instanceof WebhookProviderInterface) {
                    $this->registerStrategyInstance($strategy);
                }
            }
        }
    }

    /**
     * Dynamically register or override a provider strategy at runtime.
     *
     * @param string $name Provider name (e.g. 'mailgun', 'kavenegar', 'sendgrid')
     * @param WebhookProviderInterface|class-string<WebhookProviderInterface> $strategy
     */
    public function register(string $name, WebhookProviderInterface|string $strategy): self
    {
        $normalized = strtolower(trim($name));
        $this->registered[$normalized] = $strategy;
        unset($this->resolved[$normalized]);

        return $this;
    }

    public function resolve(string $provider): WebhookProviderInterface
    {
        $normalized = strtolower(trim($provider));

        if ($normalized === '') {
            throw new InvalidArgumentException('Webhook provider name cannot be empty.');
        }

        // 1. In-memory memoized cache
        if (isset($this->resolved[$normalized])) {
            return $this->resolved[$normalized];
        }

        // 2. Explicit runtime registration
        if (isset($this->registered[$normalized])) {
            $strategy = $this->resolveFromTarget($this->registered[$normalized]);
            if ($strategy instanceof WebhookProviderInterface) {
                return $this->resolved[$normalized] = $strategy;
            }
        }

        // 3. Dynamic IoC container resolution
        if ($this->container !== null) {
            // 3a. Direct container alias / service ID e.g. "notification.webhook.kavenegar"
            $bindingKey = "notification.webhook.{$normalized}";
            if ($this->container->bound($bindingKey)) {
                $strategy = $this->container->make($bindingKey);
                if ($strategy instanceof WebhookProviderInterface) {
                    return $this->resolved[$normalized] = $strategy;
                }
            }

            // 3b. Configuration mapping e.g. config("notification.webhooks.sendgrid")
            try {
                if (function_exists('config')) {
                    $configTarget = config("notification.webhooks.{$normalized}")
                        ?? config("notification.webhook_providers.{$normalized}");

                    if (is_string($configTarget) && ($this->container->bound($configTarget) || class_exists($configTarget))) {
                        $strategy = $this->resolveFromTarget($configTarget);
                        if ($strategy instanceof WebhookProviderInterface) {
                            return $this->resolved[$normalized] = $strategy;
                        }
                    }
                }
            } catch (Throwable $e) {
                $this->logger?->warning("Error reading config for webhook provider [{$normalized}]: {$e->getMessage()}");
            }

            // 3c. Tagged services ("notification.webhook_providers")
            try {
                if ($this->container->tagged('notification.webhook_providers')) {
                    $tagged = $this->container->tagged('notification.webhook_providers');
                    foreach ($tagged as $candidate) {
                        if ($candidate instanceof WebhookProviderInterface && $candidate->supports($normalized)) {
                            return $this->resolved[$normalized] = $candidate;
                        }
                    }
                }
            } catch (Throwable $e) {
                $this->logger?->warning("Error scanning tagged webhook providers for [{$normalized}]: {$e->getMessage()}");
            }
        }

        throw new InvalidArgumentException("Unsupported webhook provider [{$provider}].");
    }

    private function registerStrategyInstance(WebhookProviderInterface $strategy): void
    {
        foreach (['kavenegar', 'mailgun', 'sendgrid', 'twilio', 'trez', 'raygansms'] as $known) {
            if ($strategy->supports($known)) {
                $this->registered[$known] = $strategy;
            }
        }
    }

    /**
     * @param WebhookProviderInterface|class-string<WebhookProviderInterface> $target
     */
    private function resolveFromTarget(WebhookProviderInterface|string $target): WebhookProviderInterface
    {
        if ($target instanceof WebhookProviderInterface) {
            return $target;
        }

        if ($this->container !== null) {
            $instance = $this->container->make($target);
            if ($instance instanceof WebhookProviderInterface) {
                return $instance;
            }
        }

        if (class_exists($target)) {
            $instance = new $target();
            if ($instance instanceof WebhookProviderInterface) {
                return $instance;
            }
        }

        throw new InvalidArgumentException("Unable to instantiate webhook strategy [{$target}].");
    }
}
