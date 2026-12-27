<div class="header-mobile py-3 d-lg-none">
    <div class="container d-flex flex-stack">
        <a href="{{ route('admin.dashboard') }}" class="solekan-brand text-gray-900">{{ config('app.name') }}</a>
        <button id="kt_aside_toggle" type="button" class="btn btn-icon btn-active-light-primary" aria-label="باز کردن منو" aria-controls="kt_aside">
            <i class="bi bi-list fs-1" aria-hidden="true"></i>
        </button>
    </div>
</div>
<header id="kt_header" class="header py-6 py-lg-0" data-kt-sticky="true" data-kt-sticky-name="header" data-kt-sticky-offset="{lg: '300px'}">
    <div class="header-container container-xxl d-flex align-items-center justify-content-between gap-3">
        <div class="page-title d-flex flex-column justify-content-center py-3">
            <h1 class="text-gray-900 fw-bolder fs-2 mb-0">@yield('title', 'پنل مدیریت')</h1>
        </div>
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('home') }}" class="btn btn-sm btn-light d-none d-md-inline-flex">مشاهده سایت</a>
            <a href="{{ route('admin.users.profile') }}" class="d-flex align-items-center gap-2 text-gray-800 text-hover-primary" aria-label="حساب کاربری من">
                <span class="symbol symbol-35px symbol-circle"><span class="symbol-label bg-light-primary text-primary fw-bold">{{ mb_substr(auth()->user()->name, 0, 1) }}</span></span>
                <span class="fw-bold d-none d-sm-inline">{{ auth()->user()->name }}</span>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button class="btn btn-sm btn-light-danger" type="submit">خروج</button>
            </form>
        </div>
    </div>
    <div class="header-offset"></div>
</header>
