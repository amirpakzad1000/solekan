{{-- Section Type: Gallery — Unified Media Selector with Spatie Media Library
     Variables: $prefix (string)
--}}

<div class="card mb-3">
    <div class="card-header py-2 font-weight-bold text-primary">
        <i class="fa fa-images"></i> تصاویر گالری نمونه‌کار <small class="text-muted">(حداکثر ۲۰ تصویر)</small>
    </div>
    <div class="card-body">
        <div class="form-group mb-0">
            <x-media-selector
                name="gallery_ids"
                id="{{ $prefix }}_section_gallery_ids"
                label="تصاویر گالری"
                collection="portfolios"
                button-text="انتخاب یا بارگذاری تصاویر گالری"
                :multiple="true"
                :max="20"
            />
            <small class="form-text text-muted mt-2">
                <i class="fa fa-info-circle"></i> تصاویر گالری را می‌توانید مستقیماً از کتابخانه رسانه‌ها انتخاب کنید یا فایل‌های جدید بارگذاری فرمایید. عنوان، متن جایگزین (Alt) و توضیحات تصاویر را نیز می‌توانید در پنجره رسانه تنظیم نمایید.
            </small>
        </div>
    </div>
</div>

<hr class="my-2">
<p class="text-muted small mb-2"><i class="fa fa-info-circle"></i> عنوان و توضیحات کلی گالری را در تب‌های زبان (فارسی و English) وارد کنید.</p>
