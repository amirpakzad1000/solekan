@extends('User::Front.auth.master')
@section('content')
    <div class="col-md-6 col-lg-7">
        <img src="{{ asset('vendors/images/register-page-img.png') }}" alt=""/>
    </div>
    <div class="col-md-6 col-lg-5">
        <div class="login-box bg-white box-shadow border-radius-10">
            <div class="login-title">
                <h2 class="text-center text-primary">تایید کد یک‌بار مصرف</h2>
                <p class="text-center text-muted">کد تایید به شماره {{ $mobile ?? 'شما' }} ارسال شد</p>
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

            <form method="POST" action="{{ route('user.login.verify-otp') }}">
                @csrf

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
                            class="form-control @error('otp') is-invalid @enderror text-center" 
                            placeholder="000000"
                            value="{{ old('otp') }}"
                            required
                            autofocus
                            maxlength="6"
                            pattern="\d{6}"
                            style="font-size: 24px; letter-spacing: 8px;"
                        />
                        <div class="input-group-append custom">
                            <span class="input-group-text"><i class="icon-copy dw dw-padlock1"></i></span>
                        </div>
                    </div>
                    <small class="form-text text-muted">کد تایید ۶ رقمی که به شماره موبایل شما ارسال شده را وارد کنید</small>
                </div>

                <div class="row">
                    <div class="col-sm-12">
                        <div class="input-group mb-0">
                            <button class="btn btn-primary btn-lg btn-block" type="submit">
                                تایید و ورود
                            </button>
                        </div>
                        <div class="font-16 weight-600 pt-10 pb-10 text-center" data-color="#707373"
                             style="color: rgb(112, 115, 115);">
                            یا
                        </div>
                        <div class="input-group mb-0">
                            <a class="btn btn-outline-secondary btn-lg btn-block" href="{{ route('login') }}">
                                <i class="icon-copy dw dw-arrow-left"></i> بازگشت به صفحه ورود
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection



