<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <style>
        body{font:1rem/1.5 system-ui,sans-serif;background:#f5f6f8;color:#182333;margin:0}
        main{max-width:70rem;margin:2rem auto;padding:1.5rem;background:white;border-radius:.5rem}
        label{display:block;margin:.75rem 0}input:not([type=checkbox]){display:block;width:100%;box-sizing:border-box;padding:.6rem;border:1px solid #aeb9c4;border-radius:.3rem}
        button{padding:.6rem 1rem;margin:.5rem 0;background:#243c66;border:0;border-radius:.3rem;color:white;cursor:pointer}
        a{color:#243c66}form{max-width:36rem}table{width:100%;text-align:start;border-spacing:0}td,th{padding:.6rem;border-bottom:1px solid #dfe4ea}
    </style>
    @stack('styles')
</head>
<body>
<main>
    @if (session('status')) <p role="status">{{ session('status') }}</p> @endif
    @if ($errors->any()) <ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul> @endif
    @yield('breadcrumb')
    @yield('content')
</main>
@stack('scripts')
</body>
</html>
