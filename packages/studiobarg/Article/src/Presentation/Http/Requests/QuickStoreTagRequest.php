<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class QuickStoreTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        if ($user->can('create', \Studiobarg\Article\Infrastructure\Models\ArticleModel::class)) {
            return true;
        }

        return class_exists(\Studiobarg\Tag\Infrastructure\Models\TagModel::class)
            && $user->can('create', \Studiobarg\Tag\Infrastructure\Models\TagModel::class);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name_fa' => ['required', 'string', 'max:191'],
            'name_en' => ['nullable', 'string', 'max:191'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name_fa.required' => 'نام فارسی برچسب الزامی است.',
            'name_fa.max'      => 'نام فارسی برچسب نباید بیشتر از 191 کاراکتر باشد.',
            'name_en.max'      => 'نام انگلیسی برچسب نباید بیشتر از 191 کاراکتر باشد.',
        ];
    }
}
