<?php

declare(strict_types=1);

namespace Studiobarg\Seo\Presentation\ViewComposers;

use Illuminate\View\View;
use Studiobarg\Seo\Infrastructure\Services\SeoRenderer;

class SeoViewComposer
{
    public function __construct(
        private readonly SeoRenderer $seoRenderer
    ) {
    }

    public function compose(View $view): void
    {
        $data = $view->getData();
        $seoHtml = $this->seoRenderer->render(null, $data);

        $view->with('seoHtml', $seoHtml);
    }
}
