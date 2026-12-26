@extends('User::Front.auth.master')

@section('content')
<div class="col-md-6 col-lg-7">
    <img src="{{ asset('vendors/images/login-page-img.png') }}" alt=""/>
</div>
<div class="col-md-6 col-lg-5">
    <div class="login-box bg-white box-shadow border-radius-10">
        <div class="login-title">
            <h2 class="text-center text-primary">ورود با کد تایید</h2>
        </div>

        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('login.otp.send') }}">
            @csrf

            @error('mobile')
                <span class="text-danger ml-1 mb-2 mt-1">{{ $message }}</span>
            @enderror
            <div class="input-group custom">
                <input type="text" class="form-control form-control-lg @error('mobile') is-invalid @enderror"
                       name="mobile" placeholder="شماره موبایل (مثال: 09123456789)" value="{{ old('mobile') }}" required autofocus>
                <div class="input-group-append custom">
                    <span class="input-group-text"><i class="icon-copy dw dw-phone-call"></i></span>
                </div>
            </div>

            <div class="row">
                <div class="col-sm-12">
                    <div class="input-group mb-0">
                        <button class="btn btn-primary btn-lg btn-block" type="submit">ارسال کد تایید</button>
                    </div>
                    <div class="font-16 weight-600 pt-10 pb-10 text-center" data-color="#707373">یا</div>
                    <div class="input-group mb-0">
                        <a class="btn btn-outline-primary btn-lg btn-block" href="{{ route('login') }}">ورود با رمز عبور</a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
