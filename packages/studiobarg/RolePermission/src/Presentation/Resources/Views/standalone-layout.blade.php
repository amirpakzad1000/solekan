<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    <style>
        body{font:1rem/1.5 system-ui,sans-serif;margin:2rem auto;max-width:75rem;padding:0 1rem;background:#f7f8fa;color:#192637}
        .card-box{background:white;border:1px solid #d9e0e6;padding:1rem;margin:1rem 0;border-radius:.5rem}
        table{width:100%;border-collapse:collapse;text-align:start}td,th{padding:.7rem;border-bottom:1px solid #d9e0e6}
        .table-responsive{overflow:auto}input[type=text]{padding:.5rem;max-width:100%}button{padding:.5rem;cursor:pointer}
        .dropdown-menu a{display:block} .form-group{margin:1rem 0}
    </style>
    @stack('styles')
</head>
<body>
    @yield('breadcrumb')
    @if(session('success')) <p role="status">{{ session('success') }}</p> @endif
    @yield('content')
    @stack('scripts')
</body>
</html>
