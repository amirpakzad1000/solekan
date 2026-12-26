@extends(config('media.admin_layout', 'Media::layouts.admin'))

@section('title', 'آپلود رسانه جدید')

@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        @if(config('media.dashboard_route') && \Illuminate\Support\Facades\Route::has(config('media.dashboard_route')))
                        <li class="breadcrumb-item">
                            <a href="{{ route(config('media.dashboard_route')) }}">پیشخوان</a>
                        </li>
                        @endif
                        <li class="breadcrumb-item">
                            <a href="{{ route('admin.media.index') }}">گالری رسانه</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">
                            آپلود رسانه
                        </li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
@endsection

@section('content')
    <div class="pd-20 card-box mb-30">
        <div class="clearfix mb-20">
            <div class="pull-left">
                <h4 class="text-blue h4">آپلود رسانه</h4>
                <p class="text-muted font-14">فایل یا فایل‌های مورد نظر خود را برای بارگذاری در سیستم انتخاب کنید.</p>
            </div>
            <div class="pull-right">
                <a href="{{ route('admin.media.index') }}" class="btn btn-secondary btn-sm">
                    <i class="fa fa-arrow-right"></i> بازگشت به گالری
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <form action="{{ route('admin.media.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="form-group">
                <label>انتخاب فایل(ها) <span class="text-danger">*</span></label>
                <input type="file" name="file" multiple class="form-control-file form-control height-auto @error('file') is-invalid @enderror" required>
                <small class="form-text text-muted">
                    شما می‌توانید چندین فایل را به صورت همزمان انتخاب کنید. فرمت‌های مجاز: تصاویر (JPG, PNG, WebP, AVIF, SVG)، ویدیوها (MP4, WebM)، اسناد (PDF, Word) و فایل‌های فشرده.
                </small>
                @error('file')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <div class="row">
                <div class="col-md-6 form-group">
                    <label>کالکشن / دسته‌بندی</label>
                    <input type="text" name="collection" class="form-control" placeholder="default" value="{{ old('collection', 'default') }}">
                    <small class="form-text text-muted">نام کالکشن برای سازماندهی در پایگاه داده (پیش‌فرض: default)</small>
                </div>
                <div class="col-md-6 form-group">
                    <label>عنوان فایل (اختیاری)</label>
                    <input type="text" name="name" class="form-control" placeholder="نام نمایشی فایل" value="{{ old('name') }}">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 form-group">
                    <label>متن جایگزین سئو (Alt Text)</label>
                    <input type="text" name="alt_text" class="form-control" placeholder="توضیح مختصر تصویر برای موتورهای جستجو" value="{{ old('alt_text') }}">
                </div>
                <div class="col-md-6 form-group">
                    <label>توضیحات (Description / Caption)</label>
                    <input type="text" name="description" class="form-control" placeholder="توضیحات تکمیلی یا کپشن" value="{{ old('description') }}">
                </div>
            </div>

            <div class="form-group mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-upload"></i> بارگذاری فایل‌ها
                </button>
                <a href="{{ route('admin.media.index') }}" class="btn btn-outline-secondary mr-2">انصراف</a>
            </div>
        </form>
    </div>
@endsection
