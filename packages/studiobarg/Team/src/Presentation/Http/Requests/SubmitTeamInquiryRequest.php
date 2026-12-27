<?php

declare(strict_types=1);

namespace Studiobarg\Team\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class SubmitTeamInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name'    => ['required', 'string', 'min:2', 'max:150'],
            'email'   => ['required', 'email', 'max:191'],
            'website' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'min:5', 'max:3000'],
        ];
    }

    /**
     * @return array{name: string, email: string, website: ?string, message: string}
     */
    public function sanitized(): array
    {
        $website = trim(strip_tags((string) $this->input('website', '')));

        return [
            'name'    => trim(strip_tags((string) $this->input('name', ''))),
            'email'   => trim(strip_tags((string) $this->input('email', ''))),
            'website' => $website !== '' ? $website : null,
            'message' => trim(strip_tags((string) $this->input('message', ''))),
        ];
    }
}
