<div class="article-create-sidebar col-12 col-lg-4">
    {{-- دکمه‌های اقدام بالای سایدبار --}}
    <div class="article-sidebar-card pd-20 card-box mb-30 article-sidebar-card--actions">
        <h5 class="text-blue h5 mb-3 pb-2 border-bottom d-flex align-items-center justify-content-between">
            <span>عملیات فرم</span>
            <i class="fa fa-save text-primary"></i>
        </h5>
        <button type="submit" form="admin-article-form" class="btn btn-primary btn-block mb-2 font-weight-bold">
            <i class="fa fa-check-circle mr-1"></i> {{ $editing ? 'ذخیره تغییرات' : 'ذخیره مقاله' }}
        </button>
        <div class="d-flex" style="gap: 0.5rem;">
            @if($editing)
            <a href="{{ route('admin.articles.show', $article->id) }}" class="btn btn-info flex-fill" target="_blank" rel="noopener">
                <i class="fa fa-eye mr-1"></i> مشاهده
            </a>
            @endif
            <a href="{{ route('admin.articles.index') }}" class="btn btn-outline-secondary flex-fill">
                <i class="fa fa-times mr-1"></i> انصراف
            </a>
        </div>
    </div>

    <div class="article-sidebar-card pd-20 card-box mb-30">
        <h5 class="text-blue h5 mb-4 pb-2 border-bottom">تنظیمات انتشار</h5>

        <div class="form-group">
            <label for="status">وضعیت @unless($editing)<span class="text-danger">*</span>@endunless</label>
            @if($editing)
                <p>@include('article::shared.partials.status-badge', ['status' => $article->status])</p>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.articles.workflow.show', $article->id) }}">گردش کار و انتشار</a>
            @else
                <select id="status" name="status" class="form-control @error('status') is-invalid @enderror" required>
                    <option value="draft" @selected(old('status', 'draft') === 'draft')>پیش‌نویس</option>
                    <option value="pending" @selected(old('status') === 'pending')>ارسال برای بررسی</option>
                </select>
            @endif
            @error('status')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="category_id">دسته‌بندی</label>
            <select id="category_id" name="category_id" class="form-control @error('category_id') is-invalid @enderror">
                <option value="">بدون دسته‌بندی</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ old('category_id', $article?->category_id) == $category->id ? 'selected' : '' }}>
                        {{ $category->title }}
                    </option>
                @endforeach
            </select>
            @error('category_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <x-media-selector
                name="featured_image_id"
                label="تصویر شاخص مقاله"
                collection="articles"
                button-text="انتخاب یا بارگذاری تصویر شاخص"
                :value="old('featured_image_id', $article->featured_image_id ?? null)"
                :preview-url="$article->featured_image_url ?? null"
            />
            @error('featured_image_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group mb-0">
            <input type="hidden" name="is_featured" value="0">
            <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" id="is_featured" name="is_featured" value="1"
                       {{ old('is_featured', $article->is_featured ?? false) ? 'checked' : '' }}>
                <label class="custom-control-label" for="is_featured">مقاله ویژه</label>
            </div>
        </div>

        <hr class="my-3">

        <p class="text-muted small">تأیید، انتشار و زمان‌بندی در صفحه گردش کار مدیریت می‌شود.</p>

        <hr class="my-3">

        <div class="form-group">
            <label for="priority">اولویت (۰–۲۵۵)</label>
            <input type="number" id="priority" name="priority" class="form-control @error('priority') is-invalid @enderror" min="0" max="255"
                   value="{{ old('priority', $article->priority ?? 0) }}">
            @error('priority')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

    </div>
</div>
