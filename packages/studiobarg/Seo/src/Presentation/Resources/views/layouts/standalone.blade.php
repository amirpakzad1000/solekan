<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('seo::seo.title'))</title>
    <style>
        body{font:1rem/1.6 system-ui,sans-serif;max-width:76rem;margin:auto;padding:1.5rem;color:#222}
        a{color:#1454a5}.card{border:1px solid #ddd;border-radius:6px;padding:1rem;margin-bottom:1rem}
        .d-flex,.btn-group{display:flex;flex-wrap:wrap;gap:.6rem}.table-responsive{overflow-x:auto}
        table{width:100%;border-collapse:collapse}th,td{text-align:start;padding:.55rem;border-bottom:1px solid #ddd}
        label{display:block}input:not([type=checkbox]),textarea,select{width:100%;box-sizing:border-box;font:inherit;padding:.45rem}
        .mb-3{margin-bottom:1rem}.btn,button{padding:.4rem .8rem;font:inherit;cursor:pointer}
        .nav-tabs,.btn-close{display:none}.tab-pane{margin-bottom:1.5rem}.alert-danger{color:#a00}.alert-success{color:#075b33}
        .bi-pencil:after{content:"Edit"}.bi-trash:after{content:"Delete"}
        button:disabled{opacity:.5;cursor:not-allowed}
    </style>
</head>
<body>
    <main>
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
