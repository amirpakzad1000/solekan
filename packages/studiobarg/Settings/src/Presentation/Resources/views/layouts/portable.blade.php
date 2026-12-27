<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ in_array(explode('-', str_replace('_', '-', app()->getLocale()))[0], ['fa', 'ar', 'he', 'ur'], true) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
    <style>
        body { font: 1rem/1.5 system-ui, sans-serif; color: #172033; background: #f5f7fa; margin: 0; }
        main { max-width: 800px; margin: auto; padding: 2rem 1rem; }
        nav { display: flex; gap: .75rem; flex-wrap: wrap; margin-block: 1rem; }
        nav a { color: #1147a3; padding: .5rem; }
        nav a[aria-current] { font-weight: bold; border-bottom: 2px solid currentColor; }
        fieldset { border: 1px solid #d5dce7; border-radius: .5rem; padding: 1rem; margin-block: 1rem; background: white; }
        legend { font-weight: 600; }
        label { display: block; margin-block: .5rem; }
        input:not([type=file]), textarea, select { font: inherit; display: block; width: 100%; box-sizing: border-box; padding: .5rem; border: 1px solid #929bab; border-radius: .25rem; }
        img { max-width: 100%; height: auto; display: block; }
        button { font: inherit; background: #174aa3; color: white; border: 0; border-radius: .3rem; padding: .6rem 1rem; cursor: pointer; }
        [role=alert] { color: #a32121; }
    </style>
</head>
<body><main>@yield('content')</main></body>
</html>
