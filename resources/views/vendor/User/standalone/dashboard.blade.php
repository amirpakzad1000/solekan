@extends('admin.layouts.auth')
@section('title', 'حساب کاربری')
@section('content')
<h1 class="fs-2x fw-bolder text-gray-900 text-center mb-3">حساب کاربری</h1>
<p class="text-gray-500 text-center fs-6">{{ auth()->user()->name }}</p>
@can('solekan.admin')
    <a class="btn btn-primary w-100 mb-3" href="{{ route('admin.dashboard') }}">ورود به پیشخوان مدیریت</a>
@endcan
<form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="btn btn-light w-100">خروج</button></form>
@endsection
