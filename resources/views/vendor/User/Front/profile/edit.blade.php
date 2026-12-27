@extends('admin.layouts.app')
@section('title', 'حساب کاربری من')
@section('content')
<div class="solekan-page">
    <div class="mb-4"><nav aria-label="مسیر صفحه"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">پیشخوان</a></li><li class="breadcrumb-item active" aria-current="page">حساب کاربری</li></ol></nav></div>
    <section class="section"><div class="row g-3">
        <div class="col-lg-4">
            <div class="card mb-5 mb-xl-8"><div class="card-body text-center">
                @if($user->avatar_url)<img src="{{ $user->avatar_url }}" class="solekan-avatar" alt="تصویر پروفایل">@else<span class="symbol symbol-circle symbol-100px"><span class="symbol-label bg-light-primary text-primary fs-2x fw-bold">{{ mb_substr($user->name, 0, 1) }}</span></span>@endif
                <h4 class="mt-3">{{ $user->name }}</h4>
                <div class="d-flex justify-content-center gap-1 flex-wrap mb-3">@foreach($user->getRoleNames() as $role)<span class="badge badge-light-primary">{{ $role }}</span>@endforeach</div>
                <form action="{{ route('admin.users.photo') }}" method="POST" enctype="multipart/form-data" class="text-start">
                    @csrf @method('PATCH')
                    <x-admin.input name="avatar" type="file" label="تصویر پروفایل" required accept="image/jpeg,image/png,image/webp" hint="حداکثر ۲ مگابایت."/>
                    <button class="btn btn-light-primary w-100" type="submit">ذخیره تصویر</button>
                </form>
            </div></div>
        </div>
        <div class="col-lg-8">
            <div class="card mb-5 mb-xl-8">
                <div class="card-header"><h4 class="card-title fw-bolder">اطلاعات شخصی</h4></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.users.profile.update') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6"><x-admin.input name="name" label="نام و نام خانوادگی" :value="$user->name" required maxlength="190" autocomplete="name"/></div>
                            <div class="col-md-6"><x-admin.input name="email" label="ایمیل" type="email" :value="$user->email" readonly dir="ltr" hint="تغییر ایمیل احراز‌شده در این مرحله فعال نیست."/></div>
                            <div class="col-md-6"><x-admin.input name="username" label="نام کاربری" :value="$user->username" dir="ltr" maxlength="30"/></div>
                            <div class="col-md-6"><x-admin.input name="mobile" label="موبایل" type="tel" :value="$user->mobile" dir="ltr" maxlength="11"/></div>
                            <div class="col-md-6"><x-admin.input name="website" label="وب‌سایت" type="url" :value="$user->website" dir="ltr" maxlength="255"/></div>
                            <div class="col-md-6"><x-admin.input name="telegram" label="تلگرام" :value="$user->telegram" dir="ltr" maxlength="255"/></div>
                            <div class="col-12"><x-admin.input name="bio" label="درباره من" type="textarea" :value="$user->bio" rows="3" maxlength="1000"/></div>
                        </div>
                        <button class="btn btn-primary mt-3" type="submit">ذخیره اطلاعات</button>
                    </form>
                </div>
            </div>
            <div class="card mb-5 mb-xl-8">
                <div class="card-header"><h4 class="card-title fw-bolder">تغییر رمز عبور</h4></div>
                <div class="card-body">
                    @if($errors->updatePassword->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->updatePassword->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                    <form method="POST" action="{{ route('admin.users.profile.password') }}">
                        @csrf @method('PUT')
                        <x-admin.input name="current_password" label="رمز فعلی" type="password" required autocomplete="current-password"/>
                        <x-admin.input name="password" label="رمز جدید" type="password" required minlength="8" autocomplete="new-password"/>
                        <x-admin.input name="password_confirmation" label="تکرار رمز جدید" type="password" required autocomplete="new-password"/>
                        <button class="btn btn-primary" type="submit">تغییر رمز</button>
                    </form>
                </div>
            </div>
        </div>
    </div></section>
</div>
@endsection
