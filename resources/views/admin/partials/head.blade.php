<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>@yield('title', 'پنل مدیریت') | {{ config('app.name') }}</title>
@foreach($adminCss as $stylesheet)
    <link rel="stylesheet" href="{{ asset($adminAssetRoot.'/'.$stylesheet) }}">
@endforeach
<link rel="stylesheet" href="{{ asset('css/solekan-admin.css') }}">
@stack('styles')
