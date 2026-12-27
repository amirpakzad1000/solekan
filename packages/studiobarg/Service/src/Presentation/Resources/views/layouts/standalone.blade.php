<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title', config('app.name'))</title>@stack('styles')</head>
<body><main>@yield('breadcrumb') @yield('content')</main>@stack('scripts')</body>
</html>
