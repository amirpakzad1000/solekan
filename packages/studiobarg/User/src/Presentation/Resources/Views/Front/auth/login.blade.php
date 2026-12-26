@extends('User::Front.auth.master')
@section('content')
<div class="col-md-6 col-lg-5">
        <div class="login-box bg-white box-shadow border-radius-10">
            <div class="login-title">
                <h2 class="text-center text-primary">ورود به حساب کاربری</h2>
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

            <!-- Login Type Tabs -->
            <ul class="nav nav-tabs mb-3" id="loginTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link active" id="otp-tab" data-toggle="tab" href="#otp-login" role="tab" aria-controls="otp-login" aria-selected="true">
                        <i class="icon-copy dw dw-phone-call"></i> ورود با کد تایید
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link" id="password-tab" data-toggle="tab" href="#password-login" role="tab" aria-controls="password-login" aria-selected="false">
                        <i class="icon-copy dw dw-padlock1"></i> ورود با رمز عبور
                    </a>
                </li>
            </ul>

            <div class="tab-content" id="loginTabsContent">
                <!-- OTP Login Tab -->
                <div class="tab-pane fade show active" id="otp-login" role="tabpanel" aria-labelledby="otp-tab">
                    @if(session('suggest_register'))
                        <div class="alert alert-info">
                            <strong>توجه:</strong> این شماره موبایل در سیستم ثبت نشده است.
                            <a href="{{ route('register.form') }}">ثبت نام کنید</a>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.otp.form') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="mobile" class="form-label">شماره موبایل *</label>
                            @error('mobile')
                            <span class="text-danger d-block mb-2">{{ $message }}</span>
                            @enderror
                            <div class="input-group custom">
                                <input
                                    type="text"
                                    id="mobile"
                                    name="mobile"
                                    class="form-control @error('mobile') is-invalid @enderror"
                                    placeholder="09123456789"
                                    value="{{ old('mobile') }}"
                                    required
                                    autofocus
                                    maxlength="11"
                                    pattern="09\d{9}"
                                />
                                <div class="input-group-append custom">
                                    <span class="input-group-text"><i class="icon-copy dw dw-phone-call"></i></span>
                                </div>
                            </div>
                            <small class="form-text text-muted">کد تایید ۶ رقمی به این شماره ارسال خواهد شد</small>
                        </div>

                        <div class="row">
                            <div class="col-sm-12">
                                <div class="input-group mb-0">
                                    <button class="btn btn-primary btn-lg btn-block" type="submit">
                                        ارسال کد تایید
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Password Login Tab -->
                <div class="tab-pane fade" id="password-login" role="tabpanel" aria-labelledby="password-tab">
                    <form method="POST" action="{{ route('login.store') }}">
                @csrf

                @error('login')
                        <span class="text-danger ml-1 mb-2 mt-1 d-block">{{ $message }}</span>
                @enderror
                        <div class="input-group custom mb-3">
                            <input class="form-control form-control-lg @error('login') is-invalid @enderror"
                                   placeholder="ایمیل یا شماره موبایل" value="{{ old('login') }}"
                           id="login" type="text" name="login" required autofocus autocomplete="username">
                    <div class="input-group-append custom">
                        <span class="input-group-text"><i class="icon-copy dw dw-user1"></i></span>
                    </div>
                </div>

                        <div class="input-group custom mb-3">
                    <input class="form-control form-control-lg"
                                   placeholder="رمز عبور"
                           id="password"
                           type="password"
                           name="password"
                           required autocomplete="current-password">
                    <div class="input-group-append custom">
                        <span class="input-group-text"><i class="dw dw-padlock1"></i></span>
                    </div>
                </div>

                <div class="row pb-30">
                    <div class="col-6">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="remember" name="remember">
                            <label class="custom-control-label" for="remember">{{ __('Remember me') }}</label>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="forgot-password text-left">
                            <a href="{{ route('password.request') }}" class="text-primary">
                                <i class="icon-copy dw dw-lock"></i>
                                فراموشی رمز عبور
                            </a>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-12">
                        <div class="input-group mb-0">
                                    <button class="btn btn-primary btn-lg btn-block" type="submit">ورود</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

                        <div class="font-16 weight-600 pt-10 pb-10 text-center" data-color="#707373"
                             style="color: rgb(112, 115, 115);">
                یا
                        </div>
                        <div class="input-group mb-0">
                <a class="btn btn-outline-primary btn-lg btn-block" href="{{ route('register.form') }}">
                    <i class="icon-copy dw dw-user1"></i> ثبت نام جدید
                </a>
                </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-7">
        <img src="{{ asset('vendors/images/register-page-img.png') }}" alt="">
    </div>
@endsection


