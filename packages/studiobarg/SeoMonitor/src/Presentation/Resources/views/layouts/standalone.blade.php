<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('seo-monitor::seo-monitor.title'))</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; margin: 0; padding: 24px; background: #f8fafc; color: #0f172a; }
        .container { max-width: 1200px; margin: 0 auto; }
        .card-box { background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 16px; }
        .btn { display: inline-block; padding: 6px 12px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; color: #0f172a; text-decoration: none; cursor: pointer; }
        .btn-primary { background: #2563eb; border-color: #2563eb; color: #fff; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { padding: 8px 10px; border-bottom: 1px solid #e2e8f0; text-align: start; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 12px; background: #e2e8f0; }
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; background: #dcfce7; color: #166534; }
    </style>
    @stack('css')
    @stack('styles')
</head>
<body>
    <div class="container">
        @yield('breadcrumb')
        @yield('content')
    </div>
    @stack('scripts')
    @stack('js')
</body>
</html>
