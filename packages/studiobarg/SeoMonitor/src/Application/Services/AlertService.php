<?php

declare(strict_types=1);

namespace Studiobarg\SeoMonitor\Application\Services;

use Studiobarg\SeoMonitor\Application\DTOs\SeoHealthSnapshot;
use Studiobarg\SeoMonitor\Domain\Contracts\AlertRepositoryInterface;
use Studiobarg\SeoMonitor\Domain\Entities\Alert;
use Studiobarg\SeoMonitor\Domain\Ports\SeoMonitorEventPublisherInterface;
use Studiobarg\SeoMonitor\Domain\Services\AlertRuleEvaluator;
use Studiobarg\SeoMonitor\Infrastructure\Adapters\NullAlertEventPublisher;

final class AlertService
{
    private readonly SeoMonitorEventPublisherInterface $eventPublisher;

    public function __construct(
        private readonly AlertRepositoryInterface $alertRepository,
        private readonly AlertRuleEvaluator $ruleEvaluator,
        ?SeoMonitorEventPublisherInterface $eventPublisher = null
    ) {
        $this->eventPublisher = $eventPublisher ?? new NullAlertEventPublisher();
    }

    /**
     * @return array<Alert>
     */
    public function evaluateAndGenerateAlerts(SeoHealthSnapshot $snapshot): array
    {
        $alerts = $this->ruleEvaluator->evaluate($snapshot);

        foreach ($alerts as $alert) {
            $this->alertRepository->save($alert);
            $this->eventPublisher->publishAlertCreated($alert);
        }

        return $alerts;
    }
}
