<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Tests\Unit\Infrastructure\Webhooks;

use Illuminate\Container\Container;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Studiobarg\Notification\Domain\Contracts\WebhookProviderInterface;
use Studiobarg\Notification\Domain\Contracts\WebhookProviderResolverInterface;
use Studiobarg\Notification\Infrastructure\Webhooks\KavenegarWebhookStrategy;
use Studiobarg\Notification\Infrastructure\Webhooks\MailgunWebhookStrategy;
use Studiobarg\Notification\Infrastructure\Webhooks\WebhookProviderResolver;

final class WebhookProviderResolverTest extends TestCase
{
    private Container $container;

    protected function setUp(): void
    {
        parent::setUp();
        $this->container = new Container();
    }

    public function test_it_resolves_pre_registered_strategies(): void
    {
        $kavenegar = new KavenegarWebhookStrategy();
        $mailgun = new MailgunWebhookStrategy();

        $resolver = new WebhookProviderResolver(
            container: $this->container,
            providers: [$kavenegar, $mailgun]
        );

        $this->assertInstanceOf(WebhookProviderResolverInterface::class, $resolver);
        $this->assertSame($kavenegar, $resolver->resolve('kavenegar'));
        $this->assertSame($mailgun, $resolver->resolve('mailgun'));
    }

    public function test_it_adheres_to_open_closed_principle_via_runtime_registration(): void
    {
        $resolver = new WebhookProviderResolver($this->container);

        $dummyStrategy = new class implements WebhookProviderInterface {
            public function supports(string $provider): bool { return $provider === 'custom_sms'; }
            public function parse(array $payload): array {
                return [
                    'provider_reference_id' => 'ref-123',
                    'status' => 'delivered',
                    'error_message' => null,
                    'notification_id' => null,
                ];
            }
        };

        // Dynamically extend resolver without modifying its source code
        $resolver->register('custom_sms', $dummyStrategy);

        $resolved = $resolver->resolve('custom_sms');
        $this->assertSame($dummyStrategy, $resolved);

        $parsed = $resolved->parse([]);
        $this->assertSame('ref-123', $parsed['provider_reference_id']);
    }

    public function test_it_resolves_dynamically_from_ioc_container_bindings(): void
    {
        $resolver = new WebhookProviderResolver($this->container);

        $sendGridMock = new class implements WebhookProviderInterface {
            public function supports(string $provider): bool { return $provider === 'sendgrid'; }
            public function parse(array $payload): array {
                return [
                    'provider_reference_id' => 'sg-999',
                    'status' => 'delivered',
                    'error_message' => null,
                    'notification_id' => null,
                ];
            }
        };

        // External module binds into Laravel container
        $this->container->instance('notification.webhook.sendgrid', $sendGridMock);

        $resolved = $resolver->resolve('sendgrid');
        $this->assertSame($sendGridMock, $resolved);
    }

    public function test_it_throws_exception_for_unsupported_provider(): void
    {
        $resolver = new WebhookProviderResolver($this->container);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported webhook provider [unknown_gateway].');

        $resolver->resolve('unknown_gateway');
    }
}

