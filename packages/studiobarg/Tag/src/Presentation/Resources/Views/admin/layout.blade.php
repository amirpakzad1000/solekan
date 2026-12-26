<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ in_array(app()->getLocale(), ['fa', 'ar'], true) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 70rem; margin: 2rem auto; padding: 0 1rem; }
        input, textarea, button { font: inherit; margin: .25rem 0; padding: .4rem; }
        input, textarea { max-width: 100%; }
        label { display: block; } table { width: 100%; border-collapse: collapse; }
        td, th { text-align: start; padding: .6rem; border-bottom: 1px solid #ddd; }
        .tab-pane { display: block; padding-block: 1rem; } .d-inline { display: inline; }
        .pagination { display: flex; flex-wrap: wrap; gap: .75rem; list-style: none; }
    </style>
</head>
<body>
    <main>@yield('content')</main>
</body>
</html>
