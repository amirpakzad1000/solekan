@extends('Dashboard::master')

@section('title', 'ویرایش برچسب')
@section('breadcrumb')
    <div class="page-header">
        <div class="row">
            <div class="col-md-6 col-sm-12">
                <nav aria-label="breadcrumb" role="navigation">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">پیشخوان</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.articles.index') }}">مقالات</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.articles.tags.index') }}">برچسب‌ها</a></li>
                        <li class="breadcrumb-item active">ویرایش: {{ $tag->name }}</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
@endsection

@section('content')
    @include('article::shared.partials.flash-messages')

    <div class="pd-20 card-box mb-30">
        <div class="card-header"><h4>ویرایش برچسب: {{ $tag->name }}</h4></div>
        <div class="card-body">
            <ul class="nav nav-tabs mb-3" role="tablist">
                <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tab-fa" role="tab">فارسی (الزامی)</a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab-en" role="tab">English (optional)</a></li>
            </ul>
            <form action="{{ route('admin.articles.tags.update', $tag) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tab-fa" role="tabpanel">
                        <div class="form-group">
                            <label for="name">نام برچسب <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $tag->name) }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-group">
                            <label for="slug">Slug</label>
                            <input type="text" class="form-control @error('slug') is-invalid @enderror" id="slug" name="slug" value="{{ old('slug', $tag->slug) }}" dir="ltr">
                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="tab-pane fade" id="tab-en" role="tabpanel">
                        <div class="form-group">
                            <label for="en_name">نام انگلیسی (EN)</label>
                            <input type="text" class="form-control @error('en_name') is-invalid @enderror" id="en_name" name="en_name" value="{{ old('en_name', $enTranslation->name ?? '') }}" dir="ltr">
                            @error('en_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-group">
                            <label for="en_slug">Slug انگلیسی (EN)</label>
                            <div class="input-group">
                                <input type="text" class="form-control @error('en_slug') is-invalid @enderror" id="en_slug" name="en_slug" value="{{ old('en_slug', $enTranslation->slug ?? '') }}" dir="ltr">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-secondary" id="gen_en_slug_tag_edit">Gen</button>
                                </div>
                            </div>
                            @error('en_slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
                <div class="form-group mt-3">
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> به‌روزرسانی</button>
                    <a href="{{ route('admin.articles.tags.index') }}" class="btn btn-secondary">انصراف</a>
                </div>
            </form>
        </div>
    </div>
    @push('js')
    <script>
    document.getElementById('gen_en_slug_tag_edit')?.addEventListener('click', function() {
        var title = document.getElementById('en_name').value;
        if (!title) return;
        var slug = title.toLowerCase().replace(/[^a-z0-9\s-]/g, '').replace(/\s+/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
        document.getElementById('en_slug').value = slug;
    });
    </script>
    @endpush
@endsection
