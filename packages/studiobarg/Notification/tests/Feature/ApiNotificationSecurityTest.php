<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Studiobarg\Notification\Domain\Entities\NotificationMessage;
use Studiobarg\Notification\Domain\Repositories\NotificationRepositoryInterface;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;
use Studiobarg\Notification\Domain\ValueObjects\NotificationPayload;
use Studiobarg\Notification\Domain\ValueObjects\Recipient;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;
use Tests\TestCase;

final class ApiNotificationSecurityTest extends TestCase
{
    use RefreshDatabase;

    private NotificationRepositoryInterface $repository;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('auth.providers.users.model', UserModel::class);
        $this->repository = app(NotificationRepositoryInterface::class);
    }

    private function createNotificationForUser(string $userId, string $channel = 'database'): NotificationMessage
    {
        $id = (string) Str::uuid();
        $notification = NotificationMessage::create(
            id: $id,
            recipient: new Recipient(userId: $userId, email: "user_{$userId}@example.com"),
            channel: NotificationChannel::fromString($channel),
            payload: new NotificationPayload('Title for ' . $userId, 'Body for ' . $userId),
        );

        $notification->markAsQueued();
        $notification->markAsSent();
        $this->repository->save($notification);

        return $notification;
    }

    #[Test]
    public function unauthenticated_requests_to_api_are_rejected(): void
    {
        $response = $this->getJson('/api/v1/notifications');
        $response->assertStatus(401);
    }

    #[Test]
    public function read_all_strictly_scopes_mutations_to_authenticated_user_preventing_idor(): void
    {
        $userA = UserModel::factory()->create();
        $userB = UserModel::factory()->create();

        // Create 2 notifications for User A and 1 for User B
        $notifA1 = $this->createNotificationForUser((string) $userA->id);
        $notifA2 = $this->createNotificationForUser((string) $userA->id);
        $notifB = $this->createNotificationForUser((string) $userB->id);

        $this->actingAs($userA);

        $response = $this->postJson('/api/v1/notifications/read-all');
        $response->assertOk()
            ->assertJson([
                'message' => 'Notifications marked as read.',
                'marked' => 2,
            ]);

        // Verify User A notifications are read
        $this->assertTrue($this->repository->findById($notifA1->getId())?->getStatus()->isRead());
        $this->assertTrue($this->repository->findById($notifA2->getId())?->getStatus()->isRead());

        // Verify User B notification is NOT touched
        $this->assertFalse($this->repository->findById($notifB->getId())?->getStatus()->isRead());
    }

    #[Test]
    public function user_cannot_view_another_users_notification(): void
    {
        $userA = UserModel::factory()->create();
        $userB = UserModel::factory()->create();

        $notifB = $this->createNotificationForUser((string) $userB->id);

        $this->actingAs($userA);

        $response = $this->getJson('/api/v1/notifications/' . $notifB->getId());
        $response->assertStatus(404);
    }

    #[Test]
    public function user_cannot_mark_another_users_notification_as_read(): void
    {
        $userA = UserModel::factory()->create();
        $userB = UserModel::factory()->create();

        $notifB = $this->createNotificationForUser((string) $userB->id);

        $this->actingAs($userA);

        $response = $this->postJson('/api/v1/notifications/' . $notifB->getId() . '/read');
        $response->assertStatus(404);

        $this->assertFalse($this->repository->findById($notifB->getId())?->getStatus()->isRead());
    }

    #[Test]
    public function user_cannot_delete_another_users_notification(): void
    {
        $userA = UserModel::factory()->create();
        $userB = UserModel::factory()->create();

        $notifB = $this->createNotificationForUser((string) $userB->id);

        $this->actingAs($userA);

        $response = $this->deleteJson('/api/v1/notifications/' . $notifB->getId());
        $response->assertStatus(404);

        $this->assertNotNull($this->repository->findById($notifB->getId()));
    }
}
