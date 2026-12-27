<!doctype html>
<html lang="{{ $locale ?? app()->getLocale() }}" dir="{{ ($locale ?? app()->getLocale()) === 'fa' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if(!isset($seoHead))
        <title>@yield('title', config('app.name'))</title>
    @elseif(!str_contains($seoHead->html, '<title>'))
        <title>{{ $seoHead->title }}</title>
        <meta name="description" content="{{ $seoHead->description }}">
        <link rel="canonical" href="{{ $seoHead->canonicalUrl }}">
        @foreach($seoHead->hreflangAlternates as $language => $href)
            <link rel="alternate" hreflang="{{ $language }}" href="{{ $href }}">
        @endforeach
    @endif
    @stack('head')
    @stack('styles')
    <style>
        body{font:1rem/1.6 system-ui,sans-serif;max-width:70rem;margin:auto;padding:1.5rem;color:#222}
        img{max-width:100%;height:auto} .row{display:flex;flex-wrap:wrap;gap:1rem}.row>*{flex:1 1 16rem;min-width:0}
        .team-block{border:1px solid #ddd;padding:1rem}.page-breadcrumb,.list-unstyled{list-style:none;padding:0}
        .page-breadcrumb{display:flex;gap:.75rem;flex-wrap:wrap}.form-group,.mb-3{margin-bottom:1rem}
        label{display:block}input:not([type=checkbox]),textarea,select{box-sizing:border-box;max-width:100%;padding:.4rem}
        button,.btn{padding:.4rem .8rem}table{width:100%;border-collapse:collapse}th,td{padding:.5rem;border-bottom:1px solid #ddd}
        .alert{padding:.75rem;background:#f3f4f6}.alert-danger{color:#900}.alert-success{color:#064}
    </style>
</head>
<body>
    <main>
        @yield('breadcrumb')
        @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
