<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Studiobarg\User\Presentation\Http\Controllers\Admin\UserController;
use Studiobarg\User\Presentation\Http\Requests\UploadAvatarRequest;

/**
 * Host adapter for the package's legacy profile update route.
 * Only non-privileged, self-owned fields may be changed here.
 */
final class ProfileSettingsController
{
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:190'],
            'username' => ['nullable', 'string', 'min:3', 'max:30', 'regex:/^[a-zA-Z0-9_\\-\\.]+$/', Rule::unique('users', 'username')->ignore($user->getKey())],
            'mobile' => ['nullable', 'string', 'regex:/^09\\d{9}$/', Rule::unique('users', 'mobile')->ignore($user->getKey())],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'telegram' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
        ]);

        if (array_key_exists('mobile', $data) && $data['mobile'] !== $user->mobile) {
            $user->mobile_verified_at = null;
        }
        $user->fill($data)->save();

        return back()->with('success', 'تنظیمات حساب کاربری ذخیره شد.');
    }

    public function photo(UploadAvatarRequest $request, UserController $controller): RedirectResponse
    {
        $controller->userPhoto($request);

        return back()->with('success', 'تصویر پروفایل به‌روزرسانی شد.');
    }
}
