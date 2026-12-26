@extends(config('user.admin_layout', 'Dashboard::master'))

@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">پیشخوان</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">کاربران</a></li>
                        <li class="breadcrumb-item active" aria-current="page">افزودن کاربر جدید</li>
                    </ol>
                </nav>
            </div>
            <div class="col-md-6 col-sm-12 text-left">
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                    <i class="icon-copy dw dw-arrow-right"></i> بازگشت به لیست کاربران
                </a>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="pd-20 card-box mb-30">
        <div class="clearfix mb-20">
            <div class="pull-left">
                <h4 class="text-blue h4">اطلاعات کاربر جدید</h4>
                <p class="mb-0 text-muted">مشخصات هویتی و نقش‌های دسترسی کاربر را وارد نمایید.</p>
            </div>
        </div>

        <form action="{{ route('admin.users.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="row">
                <div class="col-md-6 col-sm-12">
                    <div class="form-group">
                        <label>نام و نام خانوادگی <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') form-control-danger @enderror" 
                               value="{{ old('name') }}" placeholder="مثال: علی محمدی" required>
                        <x-validation-error field="name"/>
                    </div>
                </div>

                <div class="col-md-6 col-sm-12">
                    <div class="form-group">
                        <label>آدرس ایمیل <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control @error('email') form-control-danger @enderror" 
                               value="{{ old('email') }}" placeholder="user@domain.com" required>
                        <x-validation-error field="email"/>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 col-sm-12">
                    <div class="form-group">
                        <label>شماره موبایل</label>
                        <input type="tel" name="mobile" class="form-control @error('mobile') form-control-danger @enderror" 
                               value="{{ old('mobile') }}" placeholder="09123456789">
                        <small class="form-text text-muted">شماره موبایل ۱۱ رقمی معتبر</small>
                        <x-validation-error field="mobile"/>
                    </div>
                </div>

                <div class="col-md-6 col-sm-12">
                    <div class="form-group">
                        <label>نام کاربری</label>
                        <input type="text" name="username" class="form-control @error('username') form-control-danger @enderror" 
                               value="{{ old('username') }}" placeholder="username">
                        <small class="form-text text-muted">حروف و اعداد انگلیسی (اختیاری)</small>
                        <x-validation-error field="username"/>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 col-sm-12">
                    <div class="form-group">
                        <label>رمز عبور <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control @error('password') form-control-danger @enderror" 
                               placeholder="حداقل ۸ کاراکتر ترکیبی" required>
                        <small class="form-text text-muted">شامل حروف بزرگ، کوچک، عدد و نماد</small>
                        <x-validation-error field="password"/>
                    </div>
                </div>

                <div class="col-md-6 col-sm-12">
                    <div class="form-group">
                        <label>تکرار رمز عبور <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" class="form-control" 
                               placeholder="تکرار دقیق رمز عبور" required>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 col-sm-12">
                    <div class="form-group">
                        <label>وضعیت حساب <span class="text-danger">*</span></label>
                        <select name="status" class="form-control @error('status') form-control-danger @enderror" required>
                            @foreach($viewModel->statuses() as $value => $label)
                                <option value="{{ $value }}" {{ $viewModel->isStatusSelected($value) ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <x-validation-error field="status"/>
                    </div>
                </div>

                <div class="col-md-6 col-sm-12">
                    <div class="form-group">
                        <label>تصویر پروفایل</label>
                        <input type="file" name="avatar" class="form-control-file form-control height-auto @error('avatar') form-control-danger @enderror" 
                               accept="image/jpeg,image/png,image/webp">
                        <small class="form-text text-muted">فرمت‌های JPG، PNG و WebP حداکثر ۲ مگابایت</small>
                        <x-validation-error field="avatar"/>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="weight-600">نقش‌های کاربری</label>
                <div class="row">
                    @forelse($viewModel->roles() as $role)
                        <div class="col-md-4 col-sm-6 mb-10">
                            <div class="custom-control custom-checkbox mb-5">
                                <input type="checkbox" name="roles[]" value="{{ $role->name }}" 
                                       class="custom-control-input" id="role_{{ $role->id }}"
                                       {{ $viewModel->hasRole($role->name) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="role_{{ $role->id }}">
                                    @php
                                        $roleKey = 'RolePermission::roles.' . $role->name;
                                        $roleLabel = trans($roleKey);
                                        if ($roleLabel === $roleKey) {
                                            $normalizedRoleKey = 'RolePermission::roles.' . strtolower(trim((string) $role->name));
                                            $roleLabel = trans($normalizedRoleKey) !== $normalizedRoleKey ? trans($normalizedRoleKey) : $role->name;
                                        }
                                    @endphp
                                    {{ $roleLabel }}
                                    @if(strtolower($role->name) === 'super admin')
                                        <span class="badge badge-warning badge-pill mr-1">سیستمی</span>
                                    @endif
                                </label>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <p class="text-muted">نقشی در سیستم تعریف نشده است.</p>
                        </div>
                    @endforelse
                </div>
                <x-validation-error field="roles"/>
            </div>

            <div class="form-group">
                <label>درباره کاربر (بیوگرافی)</label>
                <textarea name="bio" rows="3" class="form-control @error('bio') form-control-danger @enderror" 
                          placeholder="توضیحات تکمیلی...">{{ old('bio') }}</textarea>
                <x-validation-error field="bio"/>
            </div>

            <div class="form-group mb-0 text-left">
                <a href="{{ route('admin.users.index') }}" class="btn btn-secondary mr-2">انصراف</a>
                <button type="submit" class="btn btn-primary">
                    <i class="icon-copy dw dw-diskette mr-1"></i> ذخیره کاربر
                </button>
            </div>
        </form>
    </div>
@endsection
