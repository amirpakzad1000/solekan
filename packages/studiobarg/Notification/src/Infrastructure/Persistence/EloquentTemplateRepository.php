<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Persistence;

use DateTimeImmutable;
use Studiobarg\Notification\Domain\Entities\NotificationTemplate;
use Studiobarg\Notification\Domain\Repositories\TemplateRepositoryInterface;
use Studiobarg\Notification\Domain\ValueObjects\NotificationChannel;
use Studiobarg\Notification\Infrastructure\Models\NotificationTemplateModel;

final class EloquentTemplateRepository implements TemplateRepositoryInterface
{
    public function save(NotificationTemplate $template): void
    {
        NotificationTemplateModel::query()->updateOrCreate(
            ['id' => $template->getId()],
            [
                'code' => $template->getCode(),
                'channel' => $template->getChannel()->getValue(),
                'title_template' => $template->getTitleTemplate(),
                'body_template' => $template->getBodyTemplate(),
                'is_active' => $template->isActive(),
            ]
        );
    }

    public function findById(string $id): ?NotificationTemplate
    {
        $model = NotificationTemplateModel::query()->find($id);

        return $model ? $this->toDomain($model) : null;
    }

    public function findByCode(string $code): ?NotificationTemplate
    {
        $model = NotificationTemplateModel::query()
            ->where('code', $code)
            ->first();

        return $model ? $this->toDomain($model) : null;
    }

    public function findActiveByCode(string $code): ?NotificationTemplate
    {
        $model = NotificationTemplateModel::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->first();

        return $model ? $this->toDomain($model) : null;
    }

    public function all(): array
    {
        $models = NotificationTemplateModel::query()
            ->orderBy('code')
            ->get();

        return $models->map(fn (NotificationTemplateModel $model) => $this->toDomain($model))->all();
    }

    public function delete(string $id): void
    {
        NotificationTemplateModel::query()->where('id', $id)->delete();
    }

    private function toDomain(NotificationTemplateModel $model): NotificationTemplate
    {
        return NotificationTemplate::reconstitute(
            id: (string) $model->id,
            code: (string) $model->code,
            channel: NotificationChannel::fromString((string) $model->channel),
            titleTemplate: $model->title_template,
            bodyTemplate: (string) $model->body_template,
            isActive: (bool) $model->is_active,
            createdAt: DateTimeImmutable::createFromInterface($model->created_at),
            updatedAt: DateTimeImmutable::createFromInterface($model->updated_at),
        );
    }
}
