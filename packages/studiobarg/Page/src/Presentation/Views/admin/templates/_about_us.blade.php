{{--
    Partial: About Us Page — Section Images
    ----------------------------------------
    Variables expected (all optional / nullable):
      $aboutSectionKeys      — array of collection key strings (e.g. from EloquentPage::ABOUT_SECTION_COLLECTIONS)
      $sectionImagePreviews  — array<string, string|null> of key => URL (edit view only; null/missing on create)
--}}
<div class="card mt-3" id="about-section-images-panel">
    <div class="card-header">
        <h5 class="card-title mb-0">تصاویر بخش‌های صفحه درباره ما</h5>
    </div>
    <div class="card-body">
        @foreach(($aboutSectionKeys ?? []) as $key)
            <div class="form-group border-bottom pb-3 mb-3">
                <label class="font-weight-bold">{{ $key }}</label>

                @if(!empty($sectionImagePreviews[$key] ?? null))
                    <div class="mb-2">
                        <img src="{{ $sectionImagePreviews[$key] }}" alt="{{ $key }}" class="img-thumbnail" style="max-height: 100px;">
                        <label class="d-block mt-1">
                            <input type="checkbox" name="remove_about_section_images[{{ $key }}]" value="1"> حذف این تصویر
                        </label>
                    </div>
                @endif

                <input type="file" class="form-control-file" name="about_section_images[{{ $key }}]" accept="image/jpeg,image/png,image/webp">
            </div>
        @endforeach
    </div>
</div>

