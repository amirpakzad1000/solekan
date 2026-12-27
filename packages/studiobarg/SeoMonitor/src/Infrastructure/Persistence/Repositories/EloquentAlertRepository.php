<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Infrastructure\Persistence\Repositories;

use Studiobarg\SeoMonitor\Domain\Contracts\AlertRepositoryInterface;
use Studiobarg\SeoMonitor\Domain\Entities\Alert;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertSeverity;
use Studiobarg\SeoMonitor\Domain\ValueObjects\AlertType;
use Studiobarg\SeoMonitor\Infrastructure\Persistence\Models\EloquentAlert;

final class EloquentAlertRepository implements AlertRepositoryInterface
{
    public function save(Alert $alert): void
    {
        EloquentAlert::updateOrCreate(
            ['id' => $alert->id()],
            [
                'seoable_type' => $alert->seoableType(),
                'seoable_id' => $alert->seoableId(),
                'type' => $alert->type()->value,
                'severity' => $alert->severity()->value,
                'message' => $alert->message(),
                'metadata' => $alert->metadata(),
                'detected_at' => $alert->detectedAt(),
            ]
        );
    }

    public function findById(string $id): ?Alert
    {
        $eloquentAlert = EloquentAlert::find($id);

        if ($eloquentAlert === null) {
            return null;
        }

        return $this->toDomainEntity($eloquentAlert);
    }

    public function findAll(int $limit = 100): array
    {
        $eloquentAlerts = EloquentAlert::orderBy('detected_at', 'desc')
            ->limit($limit)
            ->get();

        return $eloquentAlerts->map(fn(EloquentAlert $alert) => $this->toDomainEntity($alert))->all();
    }

    public function findRecent(int $limit = 50): array
    {
        $eloquentAlerts = EloquentAlert::orderBy('detected_at', 'desc')
            ->limit($limit)
            ->get();

        return $eloquentAlerts->map(fn(EloquentAlert $alert) => $this->toDomainEntity($alert))->all();
    }

    public function findBySeoable(string $seoableType, string $seoableId): array
    {
        $eloquentAlerts = EloquentAlert::forSeoable($seoableType, $seoableId)
            ->orderBy('detected_at', 'desc')
            ->get();

        return $eloquentAlerts->map(fn(EloquentAlert $alert) => $this->toDomainEntity($alert))->all();
    }

    public function deleteOlderThan(\DateTimeImmutable $date): void
    {
        EloquentAlert::where('detected_at', '<', $date)->delete();
    }

    private function toDomainEntity(EloquentAlert $eloquentAlert): Alert
    {
        return Alert::create(
            id: $eloquentAlert->id,
            type: AlertType::from($eloquentAlert->type),
            severity: AlertSeverity::from($eloquentAlert->severity),
            message: $eloquentAlert->message,
            metadata: $eloquentAlert->metadata ?? [],
            seoableType: $eloquentAlert->seoable_type,
            seoableId: $eloquentAlert->seoable_id,
            detectedAt: \DateTimeImmutable::createFromInterface($eloquentAlert->detected_at)
        );
    }
}
