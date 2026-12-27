<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Tests\Unit\Domain;

use PHPUnit\Framework\TestCase;
use Studiobarg\Notification\Domain\Contracts\NotificationChannelInterface;
use Studiobarg\Notification\Domain\Entities\NotificationMessage;
use Studiobarg\Notification\Domain\Exceptions\UnsupportedChannelException;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;
use Studiobarg\Notification\Infrastructure\Channels\NotificationChannelResolver;

final class OpenClosedChannelTest extends TestCase
{
    protected function tearDown(): void
    {
        NotificationChannel::resetCustomChannels();
        parent::tearDown();
    }

    public function test_custom_channel_can_be_registered_without_modifying_domain_classes(): void
    {
        NotificationChannel::registerCustomChannel('telegram');

        $channel = NotificationChannel::fromString('telegram');
        $this->assertSame('telegram', $channel->getValue());
        $this->assertContains('telegram', NotificationChannel::all());
    }

    public function test_channel_resolver_resolves_dynamically_registered_channel(): void
    {
        NotificationChannel::registerCustomChannel('discord');
        $discordChannel = NotificationChannel::fromString('discord');

        $mockStrategy = new class implements NotificationChannelInterface {
            public bool $wasSent = false;

            public function supports(NotificationChannel $channel): bool
            {
                return $channel->getValue() === 'discord';
            }

            public function send(NotificationMessage $notification): void
            {
                $this->wasSent = true;
            }
        };

        $resolver = new NotificationChannelResolver();
        $resolver->register($mockStrategy);

        $this->assertTrue($resolver->has($discordChannel));
        $resolved = $resolver->resolve($discordChannel);

        $this->assertSame($mockStrategy, $resolved);
    }

    public function test_resolver_throws_exception_for_unsupported_channel(): void
    {
        $resolver = new NotificationChannelResolver();
        $unsupported = NotificationChannel::fromString('slack');

        $this->expectException(UnsupportedChannelException::class);
        $resolver->resolve($unsupported);
    }
}
