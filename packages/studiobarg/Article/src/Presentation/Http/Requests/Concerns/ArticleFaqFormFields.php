<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Requests\Concerns;

use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use Studiobarg\Article\Application\Services\ArticleFaqs;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;

trait ArticleFaqFormFields
{
    private ?array $normalizedFaqPayload = null;

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            try {
                $this->normalizedFaqPayload = app(ArticleFaqs::class)->formPayload($validator->getData());
            } catch (ValidationException $exception) {
                foreach ($exception->errors() as $key => $messages) {
                    foreach ($messages as $message) {
                        $validator->errors()->add($key, $message);
                    }
                }
                return;
            }

            if (!empty($this->normalizedFaqPayload['en']) && !$this->filled('title_en')) {
                $article = $this->route('article');
                if (!$article instanceof ArticleModel || !filled($article->translationForLocale('en')?->title)) {
                    $validator->errors()->add('title_en', 'برای ثبت سوالات انگلیسی، عنوان انگلیسی مقاله را وارد کنید.');
                }
            }
        });
    }

    public function validatedFaqs(): ?array
    {
        return $this->normalizedFaqPayload;
    }
}
