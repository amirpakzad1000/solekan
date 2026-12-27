@php
    $editing = $viewModel->isEdit();
    $account = $viewModel->user();
    $heading = $editing ? 'ویرایش کاربر' : 'افزودن کاربر';
@endphp
<div class="solekan-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <nav aria-label="مسیر صفحه"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">پیشخوان</a></li><li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">کاربران</a></li><li class="breadcrumb-item active" aria-current="page">{{ $heading }}</li></ol></nav>
        </div>
        <a href="{{ route('admin.users.index') }}" class="btn btn-light">بازگشت به لیست</a>
    </div>
    <form method="POST" action="{{ $editing ? route('admin.users.update', $account->id) : route('admin.users.store') }}" enctype="multipart/form-data">
        @csrf
        @if($editing) @method('PUT') @endif
        <section class="section"><div class="row g-3">
            <div class="col-12 col-xl-8">
                <div class="card mb-5 mb-xl-8">
                    <div class="card-header"><h4 class="card-title fw-bolder">اطلاعات هویتی</h4></div>
                    <div class="card-body"><div class="row g-3">
                        <div class="col-md-6"><x-admin.input name="name" label="نام و نام خانوادگی" :value="$account?->name" required maxlength="190" autocomplete="name"/></div>
                        <div class="col-md-6"><x-admin.input name="email" label="ایمیل" type="email" :value="$account?->email" required maxlength="190" dir="ltr" autocomplete="off"/></div>
                        <div class="col-md-6"><x-admin.input name="username" label="نام کاربری" :value="$account?->username" maxlength="30" dir="ltr" autocomplete="off" /></div>
                        <div class="col-md-6"><x-admin.input name="mobile" label="موبایل" type="tel" :value="$account?->mobile" maxlength="11" dir="ltr" placeholder="09xxxxxxxxx" /></div>
                        @if($editing)
                            <div class="col-md-6"><x-admin.input name="website" label="وب‌سایت" type="url" :value="$account?->website" dir="ltr" maxlength="255"/></div>
                            <div class="col-md-6"><x-admin.input name="telegram" label="تلگرام" :value="$account?->telegram" dir="ltr" maxlength="255"/></div>
                        @endif
                        <div class="col-12"><x-admin.input name="bio" label="درباره کاربر" type="textarea" :value="$account?->bio" rows="4" maxlength="1000"/></div>
                    </div></div>
                </div>
                <div class="card mb-5 mb-xl-8">
                    <div class="card-header"><h4 class="card-title fw-bolder">امنیت حساب</h4></div>
                    <div class="card-body">
                        <p class="text-muted small">رمز باید حداقل ۸ کاراکتر و شامل حروف بزرگ و کوچک، عدد و نماد باشد.</p>
                        @if($editing)
                            <x-admin.input name="new_password" label="رمز جدید" type="password" maxlength="72" autocomplete="new-password" hint="در صورت عدم تغییر خالی بگذارید."/>
                        @else
                            <div class="row g-3">
                                <div class="col-md-6"><x-admin.input name="password" label="رمز عبور" type="password" required minlength="8" maxlength="72" autocomplete="new-password"/></div>
                                <div class="col-md-6"><x-admin.input name="password_confirmation" label="تکرار رمز" type="password" required autocomplete="new-password"/></div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-12 col-xl-4">
                <div class="card mb-5 mb-xl-8">
                    <div class="card-header"><h4 class="card-title fw-bolder">وضعیت و دسترسی</h4></div>
                    <div class="card-body">
                        <label for="status" class="form-label">وضعیت</label>
                        <select name="status" id="status" @class(['form-select form-select-solid mb-3', 'is-invalid' => $errors->has('status')]) required>
                            @foreach($viewModel->statuses() as $value => $label)<option value="{{ $value }}" @selected($viewModel->isStatusSelected($value))>{{ $label }}</option>@endforeach
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <fieldset>
                            <legend class="form-label fs-6">نقش‌ها</legend>
                            @if($editing)<input type="hidden" name="role" value="">@endif
                            @forelse($viewModel->roles() as $role)
                                @php($selected = session()->hasOldInput('role') || is_array(old('roles')) ? in_array($role->name, (array) old('roles', []), true) : ($editing ? $viewModel->hasRole($role->name) : $role->name === 'user'))
                                <div class="form-check form-check-solid mb-3">
                                    <input class="form-check-input" type="checkbox" name="roles[]" id="role-{{ $role->id }}" value="{{ $role->name }}" @checked($selected)>
                                    <label class="form-check-label" for="role-{{ $role->id }}">{{ $role->name }}</label>
                                </div>
                            @empty
                                <div class="alert alert-warning">نقش‌ها هنوز ایجاد نشده‌اند. دستور <code>php artisan db:seed</code> را اجرا کنید.</div>
                            @endforelse
                            @error('roles')<div class="text-danger small">{{ $message }}</div>@enderror
                            @error('roles.*')<div class="text-danger small">{{ $message }}</div>@enderror
                        </fieldset>
                    </div>
                </div>
                <div class="card mb-5 mb-xl-8">
                    <div class="card-header"><h4 class="card-title fw-bolder">تصویر پروفایل</h4></div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            @if($account && $account->avatar_url)
                                <img src="{{ $account->avatar_url }}" class="solekan-avatar" alt="تصویر پروفایل">
                            @else
                                <span class="symbol symbol-circle symbol-100px" aria-hidden="true"><span class="symbol-label bg-light-primary text-primary fs-2x"><i class="bi bi-person"></i></span></span>
                            @endif
                        </div>
                        <x-admin.input name="avatar" label="انتخاب تصویر" type="file" accept="image/jpeg,image/png,image/webp" hint="JPG، PNG یا WebP؛ حداکثر ۲ مگابایت."/>
                    </div>
                </div>
                <div class="d-grid gap-2">
                    <button class="btn btn-primary" type="submit">{{ $editing ? 'ذخیره تغییرات' : 'ایجاد کاربر' }}</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-light">انصراف</a>
                </div>
            </div>
        </div></section>
    </form>
</div>
