<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
</head>
<body>
    <nav class="navbar bg-body-tertiary mb-4">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ route('admin.notifications.index') }}">{{ config('app.name') }}</a>
            <div class="d-flex gap-3">
                <a href="{{ route('admin.notifications.index') }}">اعلان‌ها</a>
                <a href="{{ route('admin.notifications.templates.index') }}">قالب‌ها</a>
            </div>
        </div>
    </nav>
    <main class="container-fluid">
        @yield('content')
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('js')
</body>
</html>
