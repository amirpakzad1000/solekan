<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <!-- Basic Page Info -->
    <meta charset="utf-8" />
    <title>@yield('title', 'StudioBarg')</title>

    <!-- Site favicon -->
    <link
        rel="apple-touch-icon"
        sizes="180x180"
        href="{{ asset('vendors/images/apple-touch-icon.png') }}"
    />
    <link
        rel="icon"
        type="image/png"
        sizes="32x32"
        href="{{ asset('vendors/images/favicon-32x32.png') }}"
    />
    <link
        rel="icon"
        type="image/png"
        sizes="16x16"
        href="{{ asset('vendors/images/favicon-16x16.png') }}"
    />

    <!-- Mobile Specific Metas -->
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1, maximum-scale=1"
    />

    <!-- Google Font -->
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet"
    />
    <!-- Iran Yekan Font -->
    <link rel="stylesheet" type="text/css" href="{{ asset('front/css/iranyekan.css') }}" />
    <!-- CSS -->
    <link rel="stylesheet" type="text/css" href="{{ asset('vendors/styles/core.css') }}" />
    <link
        rel="stylesheet"
        type="text/css"
        href="{{ asset('vendors/styles/icon-font.min.css') }}"
    />
    <link
        rel="stylesheet"
        type="text/css"
        href="{{ asset('src/plugins/jquery-steps/jquery.steps.css') }}"
    />
    <link rel="stylesheet" type="text/css" href="{{ asset('vendors/styles/style.css') }}" />
    @if(app()->getLocale() === 'fa')
    <link rel="stylesheet" type="text/css" href="{{ asset('front/css/custom-header.css') }}" />
    @endif
    <style>
        body, body * {
            font-family: 'IRANYekan', 'Vazir', 'Tahoma', sans-serif !important;
        }
    </style>
    @stack('style')
    @stack('styles')
</head>

<body class="login-page @yield('body_class')">
<div class="login-header box-shadow">
    <div
        class="container-fluid d-flex justify-content-between align-items-center"
    >
        <div class="brand-logo">
            <a href="{{ route('login.form') }}">
                <img src="{{ asset('vendors/images/deskapp-logo.svg') }}" alt="" />
            </a>
        </div>
        <div class="login-menu">
            <ul>
                <li><a href="{{ route('login.form') }}">ورود</a></li>
            </ul>
        </div>
    </div>
</div>
<div
    class="register-page-wrap d-flex align-items-center flex-wrap justify-content-center"
>
    <div class="container">
        <div class="row align-items-center">
       @yield('content')
        </div>
    </div>
</div>
<!-- success Popup html Start -->
<button
    type="submit"
    id="success-modal-btn"
    hidden
    data-toggle="modal"
    data-target="#success-modal"
    data-backdrop="static"
>
    Launch modal
</button>
<div
    class="modal fade"
    id="success-modal"
    tabindex="-1"
    role="dialog"
    aria-labelledby="exampleModalCenterTitle"
    aria-hidden="true"
>
    <div
        class="modal-dialog modal-dialog-centered max-width-400"
        role="document"
    >
        <div class="modal-content">
            <div class="modal-body text-center font-18">
                <h3 class="mb-20">Form Submitted!</h3>
                <div class="mb-30 text-center">
                    <img src="{{ asset('vendors/images/success.png') }}" />
                </div>
                Lorem ipsum dolor sit amet, consectetur adipisicing elit, sed do
                eiusmod
            </div>
            <div class="modal-footer justify-content-center">
                <a href="{{ route('login.form') }}" class="btn btn-primary">Done</a>
            </div>
        </div>
    </div>
</div>

<!-- js -->
<script src="{{ asset('vendors/scripts/core.js') }}"></script>
<script src="{{ asset('vendors/scripts/script.min.js') }}"></script>
<script src="{{ asset('vendors/scripts/process.js') }}"></script>
<script src="{{ asset('vendors/scripts/layout-settings.js') }}"></script>
<script src="{{ asset('src/plugins/jquery-steps/jquery.steps.js') }}"></script>
<script src="{{ asset('vendors/scripts/steps-setting.js') }}"></script>
<script src="{{ asset('front/js/auth-tabs.js') }}"></script>
@stack('scripts')
@stack('js')
</body>
</html>


