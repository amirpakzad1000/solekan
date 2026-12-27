<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Tests\Unit\Application\Handlers;

use DateTimeImmutable;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\Repository as CacheRepository;
use PHPUnit\Framework\TestCase;
use Studiobarg\Notification\Application\Commands\TrackClickCommand;
use Studiobarg\Notification\Application\Commands\TrackOpenCommand;
use Studiobarg\Notification\Application\Handlers\TrackClickHandler;
use Studiobarg\Notification\Application\Handlers\TrackOpenHandler;
use Studiobarg\Notification\Domain\Entities\NotificationMessage;
use Studiobarg\Notification\Domain\Entities\TrackingEvent;
use Studiobarg\Notification\Domain\Exceptions\InvalidTrackingTargetException;
use Studiobarg\Notification\Domain\Exceptions\TrackingCodeNotFoundException;
use Studiobarg\Notification\Domain\Repositories\NotificationRepositoryInterface;
use Studiobarg\Notification\Domain\Repositories\TrackingRepositoryInterface;
use Studiobarg\Notification\Domain\Services\NotificationTrackerService;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;
use Studiobarg\Notification\Domain\ValueObjects\NotificationPayload;
use Studiobarg\Notification\Domain\ValueObjects\NotificationStatus;
use Studiobarg\Notification\Domain\ValueObjects\Recipient;
use Studiobarg\Notification\Infrastructure\Services\CacheTrackingBurstProtector;

final class TrackingSecurityAndBurstProtectionTest extends TestCase
{
    private RateLimiter $rateLimiter;
    private CacheTrackingBurstProtector $burstProtector;
    private NotificationTrackerService $trackerService;
    private NotificationMessage $testNotification;

    protected function setUp(): void
    {
        parent::setUp();

        $cache = new CacheRepository(new ArrayStore());
        $this->rateLimiter = new RateLimiter($cache);
        $this->burstProtector = new CacheTrackingBurstProtector(
            limiter: $this->rateLimiter,
            maxAttempts: 5,
            decaySeconds: 2
        );

        $this->trackerService = new NotificationTrackerService(
            baseUrl: 'https://example.com',
            linkPath: '/t',
            pixelPath: '/p',
            codeLength: 32
        );

        $this->testNotification = NotificationMessage::create(
            id: 'notif-uuid-1234',
            recipient: new Recipient(userId: 'user-1', email: 'user@example.com'),
            channel: NotificationChannel::email(),
            payload: new NotificationPayload('Hello', 'Welcome to Studiobarg'),
        );
        $this->testNotification->assignTrackingCode('a1b2c3d4e5f60718293a4b5c6d7e8f90');
        $this->testNotification->applyTrackedBody($this->trackerService->clickUrl(
            $this->testNotification->getTrackingCode(), 'https://example.com/landing'
        ));
    }

    public function test_tracking_code_generation_is_cryptographically_secure_and_32_characters(): void
    {
        $code1 = $this->trackerService->generateTrackingCode();
        $code2 = $this->trackerService->generateTrackingCode();

        $this->assertSame(32, strlen($code1));
        $this->assertSame(32, strlen($code2));
        $this->assertNotSame($code1, $code2);
        $this->assertMatchesRegularExpression('~^[a-f0-9]{32}$~i', $code1);
    }

    public function test_target_url_encoding_and_decoding_prevents_open_redirect(): void
    {
        $validTarget = 'https://example.com/dashboard/billing';
        $encoded = NotificationTrackerService::encodeTargetUrl($validTarget);

        $this->assertSame($validTarget, NotificationTrackerService::decodeTargetUrl($encoded));

        // Malicious schemes must be strictly rejected
        $this->assertNull(NotificationTrackerService::decodeTargetUrl(base64_encode('javascript:alert(1)')));
        $this->assertNull(NotificationTrackerService::decodeTargetUrl(base64_encode('data:text/html,malicious')));
        $this->assertNull(NotificationTrackerService::decodeTargetUrl(base64_encode('//attacker.com/steal')));
        $this->assertNull(NotificationTrackerService::decodeTargetUrl(base64_encode('not-a-url')));
    }

    public function test_valid_code_cannot_redirect_to_unissued_http_target(): void
    {
        $trackingRepository = $this->createMock(TrackingRepositoryInterface::class);
        $trackingRepository->expects($this->never())->method('save');
        $notificationRepository = $this->createMock(NotificationRepositoryInterface::class);
        $notificationRepository->method('findByTrackingCode')->willReturn($this->testNotification);
        $handler = new TrackClickHandler($notificationRepository, $trackingRepository);
        $this->expectException(InvalidTrackingTargetException::class);
        $handler->handle(new TrackClickCommand(
            trackingCode: $this->testNotification->getTrackingCode(),
            encodedTarget: NotificationTrackerService::encodeTargetUrl('https://other.example/'),
            ipAddress: '10.0.0.1',
            userAgent: null,
        ));
    }

    public function test_burst_protector_identifies_scanner_bots_after_threshold(): void
    {
        $code = 'a1b2c3d4e5f60718293a4b5c6d7e8f90';
        $ip = '192.168.1.100';

        // Hits 1 to 5 must not be considered a burst
        for ($i = 1; $i <= 5; $i++) {
            $this->assertFalse(
                $this->burstProtector->isBurst('click', $code, $ip),
                "Hit {$i} should not be flagged as burst."
            );
        }

        // 6th hit from the same IP on the same code within 2 seconds IS a burst
        $this->assertTrue(
            $this->burstProtector->isBurst('click', $code, $ip),
            'Hit 6 within the 2-second window must be detected as scanner bot burst.'
        );

        // A different IP or different tracking code should have its own separate limit
        $this->assertFalse(
            $this->burstProtector->isBurst('click', $code, '192.168.1.200'),
            'Different IP should have an independent rate limit counter.'
        );
    }

    public function test_track_click_handler_gracefully_redirects_bots_without_db_pollution(): void
    {
        $trackingRepository = $this->createMock(TrackingRepositoryInterface::class);
        $notificationRepository = $this->createMock(NotificationRepositoryInterface::class);

        $notificationRepository->method('findByTrackingCode')
            ->willReturn($this->testNotification);

        // The repository MUST be called exactly 5 times, even though 8 requests are made
        $trackingRepository->expects($this->exactly(5))
            ->method('save')
            ->with($this->isInstanceOf(TrackingEvent::class));

        $handler = new TrackClickHandler(
            notifications: $notificationRepository,
            tracking: $trackingRepository,
            burstProtector: $this->burstProtector
        );

        $command = new TrackClickCommand(
            trackingCode: 'a1b2c3d4e5f60718293a4b5c6d7e8f90',
            encodedTarget: NotificationTrackerService::encodeTargetUrl('https://example.com/landing'),
            ipAddress: '10.0.0.55',
            userAgent: 'Mozilla/5.0 (Enterprise Mail Scanner / Barracuda)'
        );

        // Send 8 consecutive requests from the same scanner IP
        for ($i = 1; $i <= 8; $i++) {
            $response = $handler->handle($command);
            // Every response MUST still gracefully redirect to the target URL!
            $this->assertSame('https://example.com/landing', $response->getTargetUrl());
        }
    }

    public function test_track_open_handler_gracefully_renders_pixel_for_bots_without_db_pollution(): void
    {
        $trackingRepository = $this->createMock(TrackingRepositoryInterface::class);
        $notificationRepository = $this->createMock(NotificationRepositoryInterface::class);

        $notificationRepository->method('findByTrackingCode')
            ->willReturn($this->testNotification);

        // Exactly 5 DB records saved for 7 open requests
        $trackingRepository->expects($this->exactly(5))
            ->method('save')
            ->with($this->isInstanceOf(TrackingEvent::class));

        $handler = new TrackOpenHandler(
            notifications: $notificationRepository,
            tracking: $trackingRepository,
            burstProtector: $this->burstProtector
        );

        $command = new TrackOpenCommand(
            trackingCode: 'a1b2c3d4e5f60718293a4b5c6d7e8f90',
            ipAddress: '10.0.0.88',
            userAgent: 'Proofpoint-Email-Scanner/1.0'
        );

        for ($i = 1; $i <= 7; $i++) {
            $response = $handler->handle($command);
            // Returns valid 200 HTTP response with 1x1 GIF so recipient sees clean email
            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame('image/gif', $response->headers->get('Content-Type'));
        }
    }

    public function test_track_click_throws_exception_for_unknown_tracking_code(): void
    {
        $trackingRepository = $this->createMock(TrackingRepositoryInterface::class);
        $notificationRepository = $this->createMock(NotificationRepositoryInterface::class);

        $notificationRepository->method('findByTrackingCode')
            ->willReturn(null);

        $handler = new TrackClickHandler(
            notifications: $notificationRepository,
            tracking: $trackingRepository,
            burstProtector: $this->burstProtector
        );

        $this->expectException(TrackingCodeNotFoundException::class);

        $handler->handle(new TrackClickCommand(
            trackingCode: 'nonexistentcode12345678901234567',
            encodedTarget: NotificationTrackerService::encodeTargetUrl('https://example.com'),
            ipAddress: '1.2.3.4',
            userAgent: 'Curl/8.0'
        ));
    }
}

