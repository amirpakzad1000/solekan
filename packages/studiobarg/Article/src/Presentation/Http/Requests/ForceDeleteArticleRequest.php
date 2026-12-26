<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Studiobarg\Article\Infrastructure\Models\ArticleModel;

class ForceDeleteArticleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $articleId = (string) $this->route('id', '');
        $article = $articleId !== '' ? ArticleModel::withTrashed()->find($articleId) : null;

        return $user->can('forceDelete', $article ?? ArticleModel::class);
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            // No validation needed, just authorization
        ];
    }
}
