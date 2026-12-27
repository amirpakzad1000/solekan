<!doctype html>
<html lang="fa" dir="rtl">
<head>
    @include('admin.partials.head')
</head>
<body>
@if(is_file(public_path($mazer.'/static/js/initTheme.js')))
    <script src="{{ asset($mazer.'/static/js/initTheme.js') }}"></script>
@endif
<div id="app">
    <div id="sidebar">@include('admin.partials.sidebar')</div>
    <div id="main">
        <header class="mb-3 d-flex align-items-center justify-content-between gap-2">
            <a href="#" class="burger-btn d-block d-xl-none" aria-label="باز کردن منو"><i class="bi bi-justify fs-3"></i></a>
            <div class="ms-auto d-flex align-items-center gap-3">
                <a class="text-decoration-none" href="{{ route('admin.users.profile') }}">{{ auth()->user()->name }}</a>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button class="btn btn-outline-secondary btn-sm" type="submit"><i class="bi bi-box-arrow-right"></i> خروج</button>
                </form>
            </div>
        </header>
        @if(!$compiled && !$rtl)
            <div class="alert alert-warning">فایل‌های کامپایل‌شده Mazer در مسیر تنظیم‌شده وجود ندارند. راهنمای <code>docs/admin-user.md</code> را اجرا کنید.</div>
        @endif
        @include('admin.partials.messages')
        @yield('content')
        <footer class="text-muted small mt-4">
            <div class="footer clearfix mb-0"><span>{{ config('app.name') }} &copy; {{ now()->year }}</span></div>
        </footer>
    </div>
</div>
@include('admin.partials.scripts')
</body>
</html>
