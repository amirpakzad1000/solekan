@extends('User::Front.auth.master')

@section('content')
<div class="col-md-6 col-lg-7">
    <img src="/vendors/images/login-page-img.png" alt="">
</div>
<div class="col-md-6 col-lg-5">
    <div class="login-box bg-white box-shadow border-radius-10">
        <div class="login-title">
            <h2 class="text-center text-primary">
                @if(isset($type) && $type === 'reset_password')
                    تایید کد بازیابی رمز عبور
                @else
                    تأیید کد یک‌بار مصرف
                @endif
            </h2>
            <p class="text-center text-muted">
                @if(isset($method) && $method === 'email')
                    کد تایید ارسال شده به ایمیل 
                    <strong class="text-primary">{{ $mobile }}</strong> 
                    را وارد کنید
                @else
                    کد تایید ارسال شده به شماره 
                    <strong class="text-primary" dir="ltr">{{ substr($mobile, 0, 4) }}***{{ substr($mobile, -4) }}</strong> 
                    را وارد کنید
                @endif
            </p>
        </div>

        @if(session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ $action }}">
            @csrf

            @if(isset($type) && $type === 'reset_password')
                <div class="mb-3">
                    <label for="password" class="form-label">رمز عبور جدید *</label>
                    @error('password')
                    <span class="text-danger d-block mb-2">{{ $message }}</span>
                    @enderror
                    <div class="input-group custom">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="رمز عبور جدید"
                            required
                            autocomplete="new-password"
                        />
                        <div class="input-group-append custom">
                            <span class="input-group-text"><i class="icon-copy dw dw-padlock1"></i></span>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password_confirmation" class="form-label">تکرار رمز عبور جدید *</label>
                    @error('password_confirmation')
                    <span class="text-danger d-block mb-2">{{ $message }}</span>
                    @enderror
                    <div class="input-group custom">
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="form-control @error('password_confirmation') is-invalid @enderror"
                            placeholder="تکرار رمز عبور جدید"
                            required
                            autocomplete="new-password"
                        />
                        <div class="input-group-append custom">
                            <span class="input-group-text"><i class="icon-copy dw dw-padlock1"></i></span>
                        </div>
                    </div>
                </div>
            @endif

            <div class="mb-3">
                <label for="otp" class="form-label">کد تایید ۶ رقمی *</label>
                @error('otp')
                <span class="text-danger d-block mb-2">{{ $message }}</span>
                @enderror
                <div class="input-group custom">
                    <input
                        type="text"
                        id="otp"
                        name="otp"
                        class="form-control form-control-lg @error('otp') is-invalid @enderror text-center"
                        placeholder="_ _ _ _ _ _"
                        value="{{ old('otp') }}"
                        required
                        autofocus
                        maxlength="6"
                        pattern="\d{6}"
                        dir="ltr"
                        style="font-size: 24px; letter-spacing: 8px; font-weight: bold;"
                        autocomplete="off"
                    />
                    <div class="input-group-append custom">
                        <span class="input-group-text"><i class="icon-copy dw dw-key"></i></span>
                    </div>
                </div>
                <small class="form-text text-muted text-center">
                    <i class="icon-copy dw dw-clock"></i> کد تایید تا ۲ دقیقه معتبر است
                </small>
            </div>

            <div class="row">
                <div class="col-sm-12">
                    <div class="input-group mb-0">
                        <button class="btn btn-primary btn-lg btn-block" type="submit">
                            <i class="icon-copy dw dw-checked"></i>
                            @if(isset($type) && $type === 'reset_password')
                                تایید و تغییر رمز عبور
                            @else
                                تایید و ادامه
                            @endif
                        </button>
                    </div>
                </div>
            </div>

        </form>

        <div class="row mt-3">
            <div class="col-sm-6">
                @if(isset($type) && $type === 'reset_password')
                    <form method="POST" action="{{ route('password.reset.resend') }}" style="display: inline;">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary btn-block">
                            <i class="icon-copy dw dw-reload"></i> ارسال مجدد
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ str_replace('/verify', '/resend-otp', $action) }}" style="display: inline;">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary btn-block">
                            <i class="icon-copy dw dw-reload"></i> ارسال مجدد
                        </button>
                    </form>
                @endif
            </div>
            <div class="col-sm-6">
                <a href="{{ $back_route }}" class="btn btn-outline-secondary btn-block">
                    <i class="icon-copy dw dw-arrow-left"></i> بازگشت
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const otpInput = document.getElementById('otp');
        
        // OTP input formatting
        otpInput.addEventListener('input', function(e) {
            // Only allow numbers
            this.value = this.value.replace(/[^0-9]/g, '');
            
            // Limit to 6 digits
            if (this.value.length > 6) {
                this.value = this.value.slice(0, 6);
            }
        });

        // Paste handling
        otpInput.addEventListener('paste', function(e) {
            e.preventDefault();
            const pastedData = e.clipboardData.getData('text');
            const numbers = pastedData.replace(/[^0-9]/g, '').slice(0, 6);
            this.value = numbers;
        });

        // Focus on input
        otpInput.focus();
    });
</script>
@endpush

