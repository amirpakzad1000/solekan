<?php

declare(strict_types=1);

namespace Studiobarg\Media\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        // Support legacy flat string payloads by normalizing to Persian locale key
        if (is_string($this->input('alt'))) {
            $this->merge(['alt' => ['fa' => $this->input('alt')]]);
        }

        if (is_string($this->input('description'))) {
            $this->merge(['description' => ['fa' => $this->input('description')]]);
        }
    }

    public function rules(): array
    {
        return [
            'name'           => ['nullable', 'string', 'max:255'],
            'alt'            => ['nullable', 'array'],
            'alt.fa'         => ['nullable', 'string', 'max:255'],
            'alt.en'         => ['nullable', 'string', 'max:255'],
            'description'    => ['nullable', 'array'],
            'description.fa' => ['nullable', 'string', 'max:1000'],
            'description.en' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'alt.fa.max'          => 'متن جایگزین فارسی (alt) نباید بیشتر از ۲۵۵ کاراکتر باشد.',
            'alt.en.max'          => 'English alt text must not exceed 255 characters.',
            'description.fa.max' => 'توضیحات فارسی نباید بیشتر از ۱۰۰۰ کاراکتر باشد.',
            'description.en.max' => 'English description must not exceed 1000 characters.',
            'name.max'           => 'نام فایل نباید بیشتر از ۲۵۵ کاراکتر باشد.',
        ];
    }
}
