<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'پنل مدیریت') | {{ config('app.name') }}</title>
@php($mazerCss = $rtl ? 'app.rtl.css' : 'app.css')
@if($rtl || $compiled)
    <link rel="stylesheet" href="{{ asset($mazer.'/compiled/css/'.$mazerCss) }}">
@endif
@if(is_file(public_path($mazer.'/compiled/css/'.($rtl ? 'app-dark.rtl.css' : 'app-dark.css'))))
    <link rel="stylesheet" href="{{ asset($mazer.'/compiled/css/'.($rtl ? 'app-dark.rtl.css' : 'app-dark.css')) }}">
@endif
@if($authPage ?? false)
    @php($authCss = is_file(public_path($mazer.'/compiled/css/auth.rtl.css')) ? 'auth.rtl.css' : 'auth.css')
    @if(is_file(public_path($mazer.'/compiled/css/'.$authCss)))
        <link rel="stylesheet" href="{{ asset($mazer.'/compiled/css/'.$authCss) }}">
    @endif
@endif
<link rel="stylesheet" href="{{ asset('css/solekan-admin.css') }}">
@stack('styles')
