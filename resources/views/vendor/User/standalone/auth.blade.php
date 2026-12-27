@extends('admin.layouts.auth')
@php
    $titles = ['login' => 'ورود به سیستم', 'forgot' => 'بازیابی رمز عبور', 'reset' => 'انتخاب رمز جدید', 'verify' => 'تأیید ایمیل', 'register' => 'ثبت‌نام'];
    $actions = ['login' => 'login.store', 'forgot' => 'password.email', 'reset' => 'password.update', 'register' => 'register.store'];
@endphp
@section('title', $titles[$mode])
@section('content')
    <h1 class="fs-2x fw-bolder text-gray-900 text-center mb-3">{{ $titles[$mode] }}</h1>
    @if($mode === 'verify')
        <p class="text-gray-500 text-center fs-6 mb-4">لینک تأیید ارسال‌شده به ایمیل خود را باز کنید.</p>
        <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn btn-primary w-100" type="submit">ارسال مجدد لینک تأیید</button></form>
        <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<button class="btn btn-light w-100" type="submit">خروج</button></form>
    @else
        @if($mode === 'login')<p class="text-gray-500 text-center fs-6 mb-4">با ایمیل یا نام کاربری خود وارد شوید.</p>@endif
        @if($mode === 'forgot')<p class="text-gray-500 text-center fs-6 mb-4">ایمیل حساب را وارد کنید تا لینک بازیابی ارسال شود.</p>@endif
        <form method="POST" action="{{ route($actions[$mode]) }}">
            @csrf
            @if($mode === 'register')
                <x-admin.input name="name" label="نام" class="form-control-lg" required autocomplete="name"/>
            @endif
            @if($mode === 'login')
                <x-admin.input name="identifier" label="ایمیل یا نام کاربری" class="form-control-lg" required dir="ltr" autocomplete="username"/>
            @else
                <x-admin.input name="email" label="ایمیل" type="email" class="form-control-lg" :value="$email ?? null" required dir="ltr" autocomplete="email"/>
            @endif
            @if($mode === 'reset')<input type="hidden" name="token" value="{{ $token }}">@endif
            @unless($mode === 'forgot')
                <x-admin.input name="password" label="رمز عبور" type="password" class="form-control-lg" required :autocomplete="$mode === 'login' ? 'current-password' : 'new-password'"/>
            @endunless
            @if(in_array($mode, ['reset','register'], true))
                <x-admin.input name="password_confirmation" label="تکرار رمز عبور" type="password" class="form-control-lg" required autocomplete="new-password"/>
            @endif
            @if($mode === 'login')
                <div class="form-check form-check-solid mb-3">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
                    <label class="form-check-label" for="remember">مرا به خاطر بسپار</label>
                </div>
            @endif
            <button type="submit" class="btn btn-primary btn-lg w-100 mt-3">{{ $mode === 'forgot' ? 'ارسال لینک بازیابی' : $titles[$mode] }}</button>
        </form>
        <div class="text-center mt-4">
            @if($mode === 'login')
                <a href="{{ route('password.request') }}">رمز عبور را فراموش کرده‌اید؟</a>
                @if(config('user.registration_enabled'))<p><a href="{{ route('register') }}">ثبت‌نام</a></p>@endif
            @else
                <a href="{{ route('login') }}">بازگشت به ورود</a>
            @endif
        </div>
    @endif
@endsection
