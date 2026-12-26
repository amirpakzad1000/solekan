<?php

declare(strict_types=1);

namespace Studiobarg\Tag\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Studiobarg\Tag\Infrastructure\Models\TagModel;

final class QuickStoreTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', TagModel::class);
    }

    public function rules(): array
    {
        return [
            'name_fa' => ['required', 'string', 'min:1', 'max:191'],
            'name_en' => ['nullable', 'string', 'max:191'],
        ];
    }
}
