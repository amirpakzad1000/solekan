<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Infrastructure\Adapters;

use Studiobarg\Seo\Application\Contracts\ServiceSeoDataProviderInterface;
use Studiobarg\Seo\Application\DTOs\{BreadcrumbData, ServiceInternalLinkData, ServiceSchemaData, ServiceSeoSignals};

final class NullServiceSeoDataProvider implements ServiceSeoDataProviderInterface
{
    public function getSer(string $seoableId): ?ServiceSeoSignals { return null; }
    public function getServiceSeoSignals(string $seoableId): ?ServiceSeoSignals { return null; }
    public function getServiceSchemaData(string $seoableId): ?ServiceSchemaData { return null; }
    public function getServiceBreadcrumbData(string $seoableId): ?BreadcrumbData { return null; }
    public function getServiceInternalLinkData(string $seoableId): ?ServiceInternalLinkData { return null; }
}
