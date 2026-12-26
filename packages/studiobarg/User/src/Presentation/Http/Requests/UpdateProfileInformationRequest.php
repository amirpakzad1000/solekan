<?php

namespace Studiobarg\User\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileInformationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'username' => 'nullable|string|max:255|unique:users,username,' . auth()->id(),
            'email' => 'required|email|unique:users,email,' . auth()->id(),
            'mobile' => 'nullable|string|max:20',
            'bio' => 'nullable|string|max:1000',
            'website' => 'nullable|url|max:255',
            'telegram' => 'nullable|string|max:255',
            'card_number' => 'nullable|string|max:20',
            'shaba' => 'nullable|string|max:30',
            'headline' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:8|confirmed',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'documents' => 'nullable|array|max:5',
            'documents.*' => 'file|mimes:pdf,doc,docx|max:10240',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'نام',
            'username' => 'نام کاربری',
            'email' => 'ایمیل',
            'mobile' => 'موبایل',
            'bio' => 'بیوگرافی',
            'website' => 'وب‌سایت',
            'telegram' => 'تلگرام',
            'card_number' => 'شماره کارت',
            'shaba' => 'شبا',
            'headline' => 'عنوان شغلی',
            'password' => 'رمز عبور',
            'avatar' => 'آواتار',
            'documents' => 'مستندات',
        ];
    }
}

