@extends('User::Front.auth.master')
@section('content')
    <div class="col-md-6 col-lg-7">
        <img src="/vendors/images/login-page-img.png" alt="">
    </div>
    <div class="col-md-6 col-lg-5">
        <div class="login-box bg-white box-shadow border-radius-10">
            <div class="login-title">
                <h2 class="text-center text-primary">بازیابی رمز عبور</h2>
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

            <!-- Reset Method Tabs -->
            <ul class="nav nav-tabs mb-3" id="resetTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link active" id="sms-tab" data-toggle="tab" href="#sms-reset" role="tab" aria-controls="sms-reset" aria-selected="true">
                        <i class="icon-copy dw dw-phone-call"></i> با شماره موبایل
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link" id="email-tab" data-toggle="tab" href="#email-reset" role="tab" aria-controls="email-reset" aria-selected="false">
                        <i class="icon-copy dw dw-mail"></i> با ایمیل
                    </a>
                </li>
            </ul>

            <div class="tab-content" id="resetTabsContent">
                <!-- SMS Reset Tab -->
                <div class="tab-pane fade show active" id="sms-reset" role="tabpanel" aria-labelledby="sms-tab">
                    <form method="POST" action="{{ route('password.reset.send') }}">
                        @csrf
                        <input type="hidden" name="method" value="sms">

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

                <!-- Email Reset Tab -->
                <div class="tab-pane fade" id="email-reset" role="tabpanel" aria-labelledby="email-tab">
                    <form method="POST" action="{{ route('password.reset.send') }}">
                        @csrf
                        <input type="hidden" name="method" value="email">

                        <div class="mb-3">
                            <label for="email" class="form-label">ایمیل *</label>
                            @error('email')
                            <span class="text-danger d-block mb-2">{{ $message }}</span>
                            @enderror
                            <div class="input-group custom">
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    class="form-control @error('email') is-invalid @enderror"
                                    placeholder="example@email.com"
                                    value="{{ old('email') }}"
                                    required
                                    autofocus
                                    dir="ltr"
                                />
                                <div class="input-group-append custom">
                                    <span class="input-group-text"><i class="icon-copy dw dw-mail"></i></span>
                                </div>
                            </div>
                            <small class="form-text text-muted">کد تایید به این ایمیل ارسال خواهد شد</small>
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
            </div>

            <div class="font-16 weight-600 pt-10 pb-10 text-center" data-color="#707373"
                 style="color: rgb(112, 115, 115);">
                یا
            </div>
            <div class="input-group mb-0">
                <a class="btn btn-outline-primary btn-lg btn-block" href="{{ route('login.form') }}">
                    <i class="icon-copy dw dw-user1"></i> بازگشت به صفحه ورود
                </a>
            </div>
        </div>
    </div>
@endsection



