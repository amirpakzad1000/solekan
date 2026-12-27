<!doctype html>
<html lang="fa" dir="rtl" direction="rtl">
<head>
    @include('admin.partials.head')
</head>
<body id="kt_body" class="bg-body">
<div id="auth" class="d-flex flex-column flex-root solekan-auth">
    <main class="d-flex flex-column flex-center flex-column-fluid p-5 p-lg-10">
        <div class="w-100 w-sm-500px mw-500px mx-auto">
            <div class="text-center mb-8">
                <a href="{{ route('home') }}" class="solekan-brand text-gray-900">{{ config('app.name') }}</a>
            </div>
            <div class="card shadow-sm">
                <div class="card-body p-7 p-lg-12">
                    @include('admin.partials.asset-status')
                    @include('admin.partials.messages')
                    @yield('content')
                </div>
            </div>
        </div>
    </main>
</div>
@include('admin.partials.scripts')
</body>
</html>
