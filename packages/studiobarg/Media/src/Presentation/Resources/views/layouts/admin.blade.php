<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Media') - {{ config('app.name') }}</title>
    <style>
        body{font:1rem/1.5 system-ui,sans-serif;max-width:76rem;margin:auto;padding:1.5rem;color:#222}
        a{color:#1454a5}img{max-width:100%;height:auto}.row,.gallery-wrap>ul{display:flex;flex-wrap:wrap;gap:1rem}
        .row>*{flex:1 1 12rem;min-width:0}.gallery-wrap>ul>li{flex:1 1 16rem;max-width:24rem}
        ul,ol{list-style:none;padding:0}.breadcrumb,.pagination,.d-flex{display:flex;gap:.5rem;flex-wrap:wrap}
        .da-card,.card,.pd-20{padding:1rem;border:1px solid #ddd;border-radius:6px}.d-none,.modal{display:none}
        label{display:block}.form-group{margin-bottom:1rem}input,select,textarea,button,.btn{font:inherit;padding:.45rem;max-width:100%;box-sizing:border-box}
        button,.btn{cursor:pointer}.modal.is-open{display:grid;position:fixed;inset:0;background:#0006;place-items:center;z-index:10}
        .modal-dialog{background:white;padding:1rem;width:min(34rem,90vw);max-height:90vh;overflow:auto}.modal-footer{display:flex;gap:.5rem}
        .alert{padding:.75rem;background:#eee}.alert-danger{color:#a00}.alert-success{color:#075b33}
        .fa-pencil:after{content:"Edit"}.fa-refresh:after{content:"Regenerate"}.fa-trash:after{content:"Delete"}
        .text-truncate{overflow-wrap:anywhere}
    </style>
    @stack('styles')
</head>
<body>
    <nav><a href="{{ route('admin.media.index') }}">{{ __('Media Management') }}</a> · <a href="{{ url('/') }}">{{ __('Back to Site') }}</a></nav>
    <main>
        @yield('breadcrumb')
        @yield('content')
    </main>
    @stack('js')
</body>
</html>
