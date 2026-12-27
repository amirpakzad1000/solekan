<!doctype html>
<html lang="fa" dir="rtl" direction="rtl">
<head>
    @include('admin.partials.head')
</head>
<body id="kt_body" class="header-fixed header-tablet-and-mobile-fixed aside-fixed aside-secondary-disabled">
<div class="d-flex flex-column flex-root">
    <div class="page d-flex flex-row flex-column-fluid">
        @include('admin.partials.sidebar')
        <div id="kt_wrapper" class="wrapper d-flex flex-column flex-row-fluid">
            @include('admin.partials.header')
            <main id="kt_content" class="content d-flex flex-column flex-column-fluid">
                <div id="kt_content_container" class="container-xxl">
                    @include('admin.partials.asset-status')
                    @include('admin.partials.messages')
                    @yield('content')
                </div>
            </main>
            <footer id="kt_footer" class="footer py-4 d-flex flex-lg-column">
                <div class="container-xxl text-muted fs-7">{{ config('app.name') }} &copy; {{ now()->year }}</div>
            </footer>
        </div>
    </div>
</div>
@include('admin.partials.scripts')
</body>
</html>
