@extends('admin.layouts.app')
@section('title', 'پیشخوان')
@section('content')
<div class="page-heading"><h3>پیشخوان</h3></div>
<section class="section">
    <div class="row g-3">
        @can('solekan.users')
            <div class="col-12 col-md-6">
                <div class="card h-100"><div class="card-body d-flex align-items-center gap-3">
                    <div class="stats-icon blue"><i class="bi bi-people-fill"></i></div>
                    <div><h5>مدیریت کاربران</h5><a href="{{ route('admin.users.index') }}" class="btn btn-primary btn-sm">لیست کاربران</a></div>
                </div></div>
            </div>
        @endcan
        <div class="col-12 col-md-6">
            <div class="card h-100"><div class="card-body d-flex align-items-center gap-3">
                <div class="stats-icon green"><i class="bi bi-person-circle"></i></div>
                <div><h5>حساب کاربری من</h5><a href="{{ route('admin.users.profile') }}" class="btn btn-outline-primary btn-sm">تنظیمات حساب</a></div>
            </div></div>
        </div>
    </div>
</section>
@endsection
