<!doctype html>
<html lang="fa" dir="rtl">
<head>
    @include('admin.partials.head', ['authPage' => true])
</head>
<body>
@if(is_file(public_path($mazer.'/static/js/initTheme.js')))
    <script src="{{ asset($mazer.'/static/js/initTheme.js') }}"></script>
@endif
<div id="auth">
    <div class="row h-100 g-0">
        <div class="col-lg-5 col-12">
            <main id="auth-left">
                <div class="auth-logo">
                    <a href="{{ route('home') }}" class="solekan-brand">{{ config('app.name') }}</a>
                </div>
                @if(app()->isLocal() && !$compiled && !$rtl)
                    <p class="alert alert-warning">فایل‌های کامپایل‌شده Mazer موجود نیستند.</p>
                @endif
                @include('admin.partials.messages')
                @yield('content')
            </main>
        </div>
        <div class="col-lg-7 d-none d-lg-block"><div id="auth-right"></div></div>
    </div>
</div>
@include('admin.partials.scripts')
</body>
</html>
