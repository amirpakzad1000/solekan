@extends(config('notification.admin_layout') ?: 'notification::admin.layouts.app')

@section('title', 'ارسال اعلان جدید')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">ارسال اعلان جدید</h4>
                    <a href="{{ route('admin.notifications.index') }}" class="btn btn-secondary btn-sm">
                        <i class="bi bi-arrow-right"></i> بازگشت به لیست
                    </a>
                </div>
                <div class="card-body">
                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <form action="{{ route('admin.notifications.store') }}" method="POST">
                        @csrf

                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="recipient_id" class="form-label">گیرنده <span class="text-danger">*</span></label>
                                    <select name="recipient_id"
                                            id="recipient_id"
                                            class="form-select @error('recipient_id') is-invalid @enderror"
                                            required>
                                        <option value="">انتخاب کاربر…</option>
                                        @foreach($users as $user)
                                            @php
                                                $userId = is_array($user) ? ($user['id'] ?? '') : ($user->id ?? '');
                                                $userEmail = is_array($user) ? ($user['email'] ?? '') : ($user->email ?? '');
                                                $userMobile = is_array($user) ? ($user['mobile'] ?? '') : ($user->mobile ?? '');
                                                $userName = is_array($user) ? ($user['name'] ?? '') : ($user->name ?? '');
                                            @endphp
                                            <option value="{{ $userId }}"
                                                    data-email="{{ $userEmail }}"
                                                    data-mobile="{{ $userMobile }}"
                                                    @selected(old('recipient_id') === $userId)>
                                                {{ $userName ?: 'بدون نام' }}
                                                @if($userEmail) — {{ $userEmail }} @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('recipient_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="title" class="form-label">عنوان <span class="text-danger">*</span></label>
                                    <input type="text"
                                           name="title"
                                           id="title"
                                           value="{{ old('title') }}"
                                           class="form-control @error('title') is-invalid @enderror"
                                           maxlength="255"
                                           required>
                                    @error('title')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="body" class="form-label">متن اعلان <span class="text-danger">*</span></label>
                                    <textarea name="body"
                                              id="body"
                                              rows="6"
                                              class="form-control @error('body') is-invalid @enderror"
                                              required>{{ old('body') }}</textarea>
                                    @error('body')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">کانال‌های ارسال <span class="text-danger">*</span></label>
                                    @foreach($channels as $channel)
                                        <div class="form-check">
                                            <input class="form-check-input"
                                                   type="checkbox"
                                                   name="channels[]"
                                                   id="channel_{{ $channel }}"
                                                   value="{{ $channel }}"
                                                   @checked(in_array($channel, old('channels', ['database']), true))>
                                            <label class="form-check-label" for="channel_{{ $channel }}">
                                                {{ $channel }}
                                            </label>
                                        </div>
                                    @endforeach
                                    @error('channels')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                    @error('channels.*')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="email" class="form-label">ایمیل گیرنده</label>
                                    <input type="email"
                                           name="email"
                                           id="email"
                                           value="{{ old('email') }}"
                                           class="form-control @error('email') is-invalid @enderror"
                                           placeholder="برای کانال email">
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="mobile" class="form-label">موبایل گیرنده</label>
                                    <input type="text"
                                           name="mobile"
                                           id="mobile"
                                           value="{{ old('mobile') }}"
                                           class="form-control @error('mobile') is-invalid @enderror"
                                           placeholder="برای کانال sms"
                                           dir="ltr">
                                    @error('mobile')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send"></i> ارسال اعلان
                            </button>
                            <a href="{{ route('admin.notifications.index') }}" class="btn btn-outline-secondary">انصراف</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
    document.getElementById('recipient_id')?.addEventListener('change', function () {
        const option = this.options[this.selectedIndex];
        const email = option?.dataset?.email || '';
        const mobile = option?.dataset?.mobile || '';
        const emailInput = document.getElementById('email');
        const mobileInput = document.getElementById('mobile');
        if (emailInput && !emailInput.value) emailInput.value = email;
        if (mobileInput && !mobileInput.value) mobileInput.value = mobile;
    });
</script>
@endpush
