<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Symfony\Component\HttpFoundation\Response;

final class ApiStoreArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Token authentication is performed by VerifyArticleApiToken middleware
        return true;
    }

    public function rules(): array
    {
        return [
            'title'               => ['required', 'string', 'max:255'],
            'slug'                => ['nullable', 'string', 'max:255'],
            'body'                => ['nullable', 'string'],
            'body_html'           => ['nullable', 'string'],
            'body_delta'          => ['nullable'],
            'excerpt'             => ['nullable', 'string', 'max:1000'],
            'title_en'            => ['nullable', 'string', 'max:255'],
            'slug_en'             => ['nullable', 'string', 'max:255'],
            'excerpt_en'          => ['nullable', 'string', 'max:1000'],
            'body_html_en'        => ['nullable', 'string'],
            'body_delta_en'       => ['nullable'],
            'translations'        => ['nullable', 'array'],
            'translations.*.title'=> ['required_with:translations', 'string', 'max:255'],
            'translations.*.slug' => ['nullable', 'string', 'max:255'],
            'translations.*.body_html' => ['nullable', 'string'],
            'translations.*.body_delta' => ['nullable'],
            'translations.*.excerpt' => ['nullable', 'string', 'max:1000'],
            'status'              => ['nullable', 'string', 'in:draft,published,archived,pending'],
            'category_id'         => ['nullable', 'string'],
            'author_id'           => ['nullable', 'string'],
            'published_at'        => ['nullable', 'date'],
            'scheduled_at'        => ['nullable', 'date'],
            'is_featured'         => ['nullable', 'boolean'],
            'tags'                => ['nullable', 'array'],
            'tags.*'              => ['string'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validation errors occurred.',
            'errors'  => $validator->errors(),
        ], Response::HTTP_UNPROCESSABLE_ENTITY));
    }
}
