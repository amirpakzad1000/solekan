<?php

declare(strict_types=1);

namespace Studiobarg\Category\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Studiobarg\Category\Domain\Ports\CategoryContextRegistryInterface;
use Studiobarg\Category\Domain\Repositories\CategoryRepositoryInterface;
use Studiobarg\Category\Domain\ValueObjects\Context;
use Studiobarg\Category\Infrastructure\EloquentCategory;

final class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $categoryId = (string) $this->route('category');
        $model = $categoryId !== '' ? EloquentCategory::query()->find($categoryId) : null;

        return $this->user()?->can('update', $model ?? EloquentCategory::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $rawContext = $this->input('type', $this->input('context'));
        $rawParent = $this->input('parent_id');

        $merge = [
            'is_active' => $this->boolean('is_active'),
            'parent_id' => is_string($rawParent) && trim($rawParent) !== '' ? trim($rawParent) : null,
        ];

        if (is_string($rawContext) && trim($rawContext) !== '') {
            $merge['context'] = Context::normalize($rawContext);
        }

        $this->merge($merge);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(
        CategoryContextRegistryInterface $contextRegistry,
        CategoryRepositoryInterface $repository,
    ): array {
        $allowedContexts = $contextRegistry->keys();
        $locales = (array) config('category.locales', ['fa', 'en']);
        $defaultLocale = (string) config('category.default_locale', $locales[0] ?? 'fa');
        $categoryId = (string) $this->route('category');

        $rules = [
            'context' => ['required', 'string', 'max:64', Rule::in($allowedContexts)],
            'parent_id' => [
                'nullable',
                'string',
                'max:64',
                'exists:categories,id',
                static function (string $attribute, mixed $value, \Closure $fail) use ($categoryId, $repository): void {
                    if (!is_string($value) || $value === '' || $categoryId === '') {
                        return;
                    }

                    if ($value === $categoryId || in_array($value, $repository->getDescendantIds($categoryId), true)) {
                        $fail(__('category::category.validation.cycle_detected'));
                    }
                },
            ],
            'is_active' => ['boolean'],
            'translations' => ['required', 'array'],
        ];

        foreach ($locales as $locale) {
            if (!is_string($locale) || $locale === '') {
                continue;
            }

            $isPrimary = $locale === $defaultLocale;
            $rules["translations.{$locale}"] = ['nullable', 'array'];
            $rules["translations.{$locale}.name"] = [$isPrimary ? 'required' : 'nullable', 'string', 'max:255'];
            $rules["translations.{$locale}.slug"] = ['nullable', 'string', 'max:255'];
            $rules["translations.{$locale}.description"] = ['nullable', 'string', 'max:2000'];
            $rules["translations.{$locale}.meta_title"] = ['nullable', 'string', 'max:255'];
            $rules["translations.{$locale}.meta_description"] = ['nullable', 'string', 'max:500'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'context.required' => __('category::category.validation.context_required'),
            'context.in' => __('category::category.validation.context_invalid'),
            'parent_id.exists' => __('category::category.validation.parent_exists'),
        ];
    }
}
