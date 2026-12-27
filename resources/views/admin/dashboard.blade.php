@extends('admin.layouts.app')
@section('title', 'پیشخوان')
@section('content')
<div class="row g-5 g-xl-8">
    @can('solekan.users')
        <div class="col-12 col-md-6">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center gap-4">
                    <span class="symbol symbol-60px"><span class="symbol-label bg-light-primary text-primary"><i class="bi bi-people-fill fs-2x" aria-hidden="true"></i></span></span>
                    <div><h2 class="fw-bolder fs-4 text-gray-900">مدیریت کاربران</h2><a href="{{ route('admin.users.index') }}" class="btn btn-light-primary btn-sm">لیست کاربران</a></div>
                </div>
            </div>
        </div>
    @endcan
    <div class="col-12 col-md-6">
        <div class="card h-100">
            <div class="card-body d-flex align-items-center gap-4">
                <span class="symbol symbol-60px"><span class="symbol-label bg-light-success text-success"><i class="bi bi-person-circle fs-2x" aria-hidden="true"></i></span></span>
                <div><h2 class="fw-bolder fs-4 text-gray-900">حساب کاربری من</h2><a href="{{ route('admin.users.profile') }}" class="btn btn-light-primary btn-sm">تنظیمات حساب</a></div>
            </div>
        </div>
    </div>
</div>
@endsection
