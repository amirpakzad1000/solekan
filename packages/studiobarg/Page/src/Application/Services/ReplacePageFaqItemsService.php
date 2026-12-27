<?php

declare(strict_types=1);

namespace Studiobarg\Page\Application\Services;

use Illuminate\Validation\ValidationException;
use Studiobarg\Page\Domain\Repositories\PageFaqRepositoryInterface;
use Studiobarg\Page\Infrastructure\Persistence\Eloquent\Models\EloquentPage;

/**
 * Application service: replace FAQ items for a page per locale.
 * Validates locale, normalizes items (trim, drop empty), assigns sort_order, saves transactionally, touches page.
 */
final class ReplacePageFaqItemsService
{
    public function __construct(
        private PageFaqRepositoryInterface $faqRepository
    ) {
    }

    /**
     * Replace FAQ items for the given page and locale.
     *
     * @param array<int, array{question?: mixed, answer?: mixed}> $items Raw payload (question/answer per index)
     */
    public function __invoke(string $pageId, string $locale, array $items): void
    {
        $supported = config('locale.supported', ['fa', 'en']);
        if (!in_array($locale, $supported, true)) {
            throw ValidationException::withMessages(['faqs' => ['Invalid locale for FAQ.']]);
        }

        $normalized = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $question = isset($item['question']) ? trim((string) $item['question']) : '';
            $answer = isset($item['answer']) ? trim((string) $item['answer']) : '';
            if ($question === '' && $answer === '') {
                continue;
            }
            $normalized[] = [
                'question' => $question !== '' ? $question : ' ',
                'answer' => $answer,
            ];
        }

        $this->faqRepository->replaceAll($pageId, $locale, $normalized);

        $page = EloquentPage::find($pageId);
        if ($page !== null) {
            $page->touch();
        }
    }
}
