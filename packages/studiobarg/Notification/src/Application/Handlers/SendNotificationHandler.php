<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Application\Handlers;

use Studiobarg\Notification\Application\Contracts\NotificationEventPublisherInterface;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Studiobarg\Notification\Application\Commands\SendNotificationCommand;
use Studiobarg\Notification\Domain\Entities\NotificationMessage;
use Studiobarg\Notification\Domain\Entities\NotificationSetting;
use Studiobarg\Notification\Domain\Events\NotificationCreated;
use Studiobarg\Notification\Domain\Exceptions\ChannelDisabledException;
use Studiobarg\Notification\Domain\Exceptions\TemplateNotFoundException;
use Studiobarg\Notification\Domain\Repositories\NotificationRepositoryInterface;
use Studiobarg\Notification\Domain\Repositories\NotificationSettingRepositoryInterface;
use Studiobarg\Notification\Domain\Repositories\TemplateRepositoryInterface;
use Studiobarg\Notification\Domain\Services\TemplateCompilerInterface;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;
use Studiobarg\Notification\Domain\ValueObjects\NotificationPayload;
use Studiobarg\Notification\Domain\ValueObjects\Recipient;

final class SendNotificationHandler
{
    public function __construct(
        private readonly NotificationRepositoryInterface $notificationRepository,
        private readonly NotificationSettingRepositoryInterface $settingRepository,
        private readonly TemplateRepositoryInterface $templateRepository,
        private readonly TemplateCompilerInterface $templateCompiler,
        private readonly NotificationEventPublisherInterface $eventBus,
    ) {}

    /**
     * Creates one persisted notification per requested channel and publishes integration events.
     * Actual delivery is async (listener → dispatcher → queue job in Infrastructure).
     *
     * @return list<string> created notification IDs
     */
    public function handle(SendNotificationCommand $command): array
    {
        if ($command->channels === []) {
            throw new InvalidArgumentException('At least one notification channel is required.');
        }

        $payload = $this->resolvePayload($command);
        $settings = $this->resolveSettings($command->recipientId);
        $recipient = new Recipient(
            userId: $command->recipientId,
            email: $command->email,
            mobile: $command->mobile,
        );

        $channels = array_map(static fn ($value) => NotificationChannel::fromString($value), array_unique($command->channels));
        foreach ($channels as $channel) {
            if (! $settings->isChannelEnabled($channel)) {
                throw ChannelDisabledException::forUser($command->recipientId, $channel->getValue());
            }
            if ($channel->isEmail() && $recipient->getEmail() === null) {
                throw new InvalidArgumentException('Recipient email is required for email delivery.');
            }
            if ($channel->isSms() && $recipient->getMobile() === null) {
                throw new InvalidArgumentException('Recipient mobile is required for SMS delivery.');
            }
        }

        $createdIds = [];
        foreach ($channels as $channel) {
            $id = (string) Str::uuid();
            $notification = NotificationMessage::create(
                id: $id,
                recipient: $recipient,
                channel: $channel,
                payload: $payload,
            );

            $this->notificationRepository->save($notification);
            $this->publishDomainEvents($notification);
            $createdIds[] = $id;
        }

        return $createdIds;
    }

    private function resolvePayload(SendNotificationCommand $command): NotificationPayload
    {
        if ($command->templateCode !== null && trim($command->templateCode) !== '') {
            $template = $this->templateRepository->findActiveByCode(trim($command->templateCode));

            if ($template === null) {
                throw TemplateNotFoundException::byCode(trim($command->templateCode));
            }

            $compiledTitle = $template->getTitleTemplate() !== null
                ? $this->templateCompiler->compile($template->getTitleTemplate(), $command->data)
                : ($command->title ?? '');

            $title = trim($compiledTitle) !== ''
                ? $compiledTitle
                : $template->getCode();

            $body = $this->templateCompiler->compile($template->getBodyTemplate(), $command->data);

            return new NotificationPayload(
                title: $title,
                body: $body,
                data: array_merge($command->data, [
                    'template_code' => $template->getCode(),
                ]),
            );
        }

        if ($command->title === null || $command->body === null) {
            throw new InvalidArgumentException(
                'Title and body are required when template_code is not provided.'
            );
        }

        return new NotificationPayload(
            title: $this->templateCompiler->sanitizeString($command->title),
            body: $this->templateCompiler->sanitizeString($command->body),
            data: $command->data,
        );
    }

    private function resolveSettings(string $userId): NotificationSetting
    {
        $settings = $this->settingRepository->findByUserId($userId);

        if ($settings !== null) {
            return $settings;
        }

        $settings = NotificationSetting::create(
            id: (string) Str::uuid(),
            userId: $userId,
        );
        $this->settingRepository->save($settings);

        return $settings;
    }

    private function publishDomainEvents(NotificationMessage $notification): void
    {
        foreach ($notification->pullEvents() as $event) {
            if ($event instanceof NotificationCreated) {
                $this->eventBus->publish($event);
            }
        }
    }
}
