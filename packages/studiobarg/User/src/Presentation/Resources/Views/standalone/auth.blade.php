@extends('User::standalone.layout')
@section('content')
    @if ($mode === 'verify')
        <h1>{{ __('Verify your email') }}</h1>
        <p>{{ __('Open the signed link sent to your email address.') }}</p>
        <form method="post" action="{{ route('verification.send') }}">@csrf<button>{{ __('Resend verification link') }}</button></form>
        <form method="post" action="{{ route('logout') }}">@csrf<button>{{ __('Log out') }}</button></form>
    @else
        @php
            $actions = ['login'=>'login.store','register'=>'register.store','forgot'=>'password.email','reset'=>'password.update'];
            $titles = ['login'=>'Log in','register'=>'Register','forgot'=>'Reset password','reset'=>'Choose a new password'];
        @endphp
        <h1>{{ __($titles[$mode]) }}</h1>
        <form method="post" action="{{ route($actions[$mode]) }}">
            @csrf
            @if ($mode === 'register')
                <label>{{ __('Name') }}<input required name="name" autocomplete="name" value="{{ old('name') }}"></label>
            @endif
            @if ($mode === 'login')
                <label>{{ __('Email or username') }}<input required name="identifier" autocomplete="username" value="{{ old('identifier') }}"></label>
            @else
                <label>{{ __('Email') }}<input required type="email" name="email" autocomplete="email" value="{{ old('email', $email ?? '') }}"></label>
            @endif
            @if ($mode === 'reset') <input type="hidden" name="token" value="{{ $token }}"> @endif
            @if ($mode !== 'forgot')
                <label>{{ __('Password') }}<input required type="password" name="password" autocomplete="{{ $mode === 'login' ? 'current-password' : 'new-password' }}"></label>
            @endif
            @if ($mode === 'register' || $mode === 'reset')
                <label>{{ __('Confirm password') }}<input required type="password" name="password_confirmation" autocomplete="new-password"></label>
            @endif
            <button>{{ __($titles[$mode]) }}</button>
        </form>
        @if ($mode === 'login')
            @if(config('user.registration_enabled')) <a href="{{ route('register') }}">{{ __('Register') }}</a> @endif
            <a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
        @else
            <a href="{{ route('login') }}">{{ __('Log in') }}</a>
        @endif
    @endif
@endsection
