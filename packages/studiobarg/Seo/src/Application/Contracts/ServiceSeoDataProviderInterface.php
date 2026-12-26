<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Application\Contracts;

use Studiobarg\Seo\Application\DTOs\BreadcrumbData;
use Studiobarg\Seo\Application\DTOs\ServiceInternalLinkData;
use Studiobarg\Seo\Application\DTOs\ServiceSchemaData;
use Studiobarg\Seo\Application\DTOs\ServiceSeoSignals;

interface ServiceSeoDataProviderInterface
{
    public function getSer(string $seoableId): ?ServiceSeoSignals;
    
    public function getServiceSchemaData(string $seoableId): ?ServiceSchemaData;
    
    public function getServiceBreadcrumbData(string $seoableId): ?BreadcrumbData;
    
    public function getServiceInternalLinkData(string $seoableId): ?ServiceInternalLinkData;

    public function getServiceSeoSignals(string $seoableId);
}
