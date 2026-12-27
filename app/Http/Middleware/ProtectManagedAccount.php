<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\Response;

final class ProtectManagedAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('admin.users.edit', 'admin.users.update', 'admin.users.destroy')
            && (string) $request->route('user') === (string) $request->user()->getAuthIdentifier()) {
            abort(403, 'Use profile settings for your own account.');
        }

        if ($request->routeIs('admin.users.store', 'admin.users.update')) {
            $role = Rule::exists('roles', 'name')->where('guard_name', 'web');
            $password = Password::min(8)->mixedCase()->numbers()->symbols();
            $byteLimit = static function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && strlen($value) > 72) {
                    $fail('رمز عبور نباید بیش از ۷۲ بایت باشد.');
                }
            };
            $request->validate([
                'roles' => ['nullable', 'array'],
                'roles.*' => ['string', $role],
                'role' => ['nullable', 'string', $role],
                'password' => $request->routeIs('admin.users.store') ? ['required', 'string', $password, $byteLimit, 'confirmed'] : ['prohibited'],
                'new_password' => $request->routeIs('admin.users.update') ? ['nullable', 'string', $password, $byteLimit] : ['prohibited'],
            ]);
        }

        $response = $next($request);

        // Legacy package catch blocks can flash raw request input and exception messages.
        if ($request->hasSession()) {
            $input = (array) $request->session()->get('_old_input', []);
            foreach (['password', 'password_confirmation', 'new_password', 'current_password'] as $key) {
                unset($input[$key]);
            }
            if ($request->session()->has('_old_input')) {
                $request->session()->put('_old_input', $input);
            }
            if ($request->session()->has('error')) {
                $request->session()->flash('error', 'عملیات انجام نشد. اطلاعات واردشده را بررسی کنید.');
            }
        }

        return $response;
    }
}
