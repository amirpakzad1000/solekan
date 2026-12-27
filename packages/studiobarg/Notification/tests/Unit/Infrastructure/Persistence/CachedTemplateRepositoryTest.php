<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Tests\Unit\Infrastructure\Persistence;

use DateTimeImmutable;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use PHPUnit\Framework\TestCase;
use Studiobarg\Notification\Domain\Entities\NotificationTemplate;
use Studiobarg\Notification\Domain\Repositories\TemplateRepositoryInterface;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;
use Studiobarg\Notification\Infrastructure\Persistence\CachedTemplateRepository;

final class CachedTemplateRepositoryTest extends TestCase
{
    private TemplateRepositoryInterface $innerMock;
    private CacheRepository $cache;
    private CachedTemplateRepository $cachedRepo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->innerMock = $this->createMock(TemplateRepositoryInterface::class);
        $this->cache = new CacheRepository(new ArrayStore());
        $this->cachedRepo = new CachedTemplateRepository($this->innerMock, $this->cache);
    }

    public function test_find_active_by_code_caches_template(): void
    {
        $template = NotificationTemplate::reconstitute(
            id: 'tmpl-123',
            code: 'welcome_email',
            channel: NotificationChannel::email(),
            titleTemplate: 'Welcome {{ name }}',
            bodyTemplate: 'Glad to have you!',
            isActive: true,
            createdAt: new DateTimeImmutable(),
            updatedAt: new DateTimeImmutable(),
        );

        // Expect inner repository to be called exactly once
        $this->innerMock->expects($this->once())
            ->method('findActiveByCode')
            ->with('welcome_email')
            ->willReturn($template);

        // First call: populates cache from inner
        $first = $this->cachedRepo->findActiveByCode('welcome_email');
        $this->assertNotNull($first);
        $this->assertSame('tmpl-123', $first->getId());

        // Second call: served strictly from cache, innerMock is NOT called again
        $second = $this->cachedRepo->findActiveByCode('welcome_email');
        $this->assertNotNull($second);
        $this->assertSame('tmpl-123', $second->getId());
    }

    public function test_save_invalidates_old_alias_and_all_cache_on_non_tagged_store(): void
    {
        $template = NotificationTemplate::create('tmpl-123', 'old_code', NotificationChannel::sms(), 'Body');
        $this->innerMock->expects($this->exactly(2))->method('findActiveByCode')
            ->with('old_code')->willReturnOnConsecutiveCalls($template, null);
        $this->innerMock->expects($this->once())->method('save');

        $loaded = $this->cachedRepo->findActiveByCode('old_code');
        $loaded->rename('new_code');
        self::assertSame('old_code', $this->cachedRepo->findActiveByCode('old_code')->getCode());
        $this->cachedRepo->save($loaded);
        self::assertNull($this->cachedRepo->findActiveByCode('old_code'));
    }

    public function test_delete_and_flush_invalidate_cached_id(): void
    {
        $template = NotificationTemplate::create('tmpl-999', 'abandoned_cart', NotificationChannel::email(), 'Body');
        $this->innerMock->expects($this->exactly(3))->method('findById')
            ->with('tmpl-999')->willReturnOnConsecutiveCalls($template, $template, null);
        $this->innerMock->expects($this->once())->method('delete')->with('tmpl-999');

        self::assertNotNull($this->cachedRepo->findById('tmpl-999'));
        self::assertNotNull($this->cachedRepo->findById('tmpl-999'));
        $this->cachedRepo->flushAll();
        self::assertNotNull($this->cachedRepo->findById('tmpl-999'));
        $this->cachedRepo->delete('tmpl-999');
        self::assertNull($this->cachedRepo->findById('tmpl-999'));
    }
}
