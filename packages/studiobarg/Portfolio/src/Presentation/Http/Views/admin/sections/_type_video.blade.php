{{-- Section Type: Video — Supports both URL and file upload
     Variables: $prefix (string)
--}}

<div class="card">
    <div class="card-header">
        <h6 class="mb-0">
            <i class="fa fa-video"></i> تنظیمات ویدیو
        </h6>
    </div>
    <div class="card-body">
        
        {{-- Video Source Type Selection --}}
        <div class="form-group">
            <label>نوع منبع ویدیو <span class="text-danger">*</span></label>
            <select name="video_source_type" id="{{ $prefix }}-video-source-type" class="form-control">
                <option value="url" selected>🔗 لینک ویدیو (YouTube، Vimeo، آپارات یا آدرس مستقیم)</option>
                <option value="upload">📁 آدرس مستقیم فایل ویدیویی</option>
            </select>
        </div>

        {{-- URL Input Section --}}
        <div id="{{ $prefix }}-video-url-section" class="video-source-section">
            <div class="form-group">
                <label>آدرس ویدیو <span class="text-danger">*</span></label>
                <input type="url" name="video_url"
                       id="{{ $prefix }}-video-url"
                       class="form-control" maxlength="2048" dir="ltr"
                       placeholder="https://www.youtube.com/watch?v=... یا https://vimeo.com/... یا https://aparat.com/v/...">
                <small class="text-muted">
                    <i class="fa fa-info-circle"></i> 
                    پشتیبانی از YouTube، Vimeo، آپارات یا آدرس مستقیم فایل (MP4، WebM)
                </small>
            </div>
        </div>

        {{-- Direct File URL Section --}}
        <div id="{{ $prefix }}-video-file-section" class="video-source-section" style="display: none;">
            <div class="form-group">
                <label>آدرس مستقیم فایل ویدیو (MP4/WebM) <span class="text-danger">*</span></label>
                <input type="text" name="video_file_url" id="{{ $prefix }}-video-file-url" class="form-control" placeholder="https://.../video.mp4" dir="ltr">
                <small class="text-muted">
                    <i class="fa fa-info-circle"></i> 
                    آدرس مستقیم فایل ویدیو را وارد فرمایید
                </small>
            </div>
        </div>

        {{-- Custom Thumbnail via Media Selector --}}
        <div class="form-group mt-3">
            <x-media-selector
                name="video_thumbnail_id"
                id="{{ $prefix }}_video_thumbnail_id"
                label="تصویر شاخص ویدیو (اختیاری)"
                collection="portfolios"
                button-text="انتخاب تصویر شاخص از رسانه‌ها"
            />
            <small class="text-muted mt-1 d-block">
                اگر انتخاب نکنید، تصویر پیش‌فرض ویدیو نمایش داده خواهد شد.
            </small>
        </div>

        {{-- Video Settings --}}
        <hr class="my-3">
        <h6 class="text-muted mb-3">
            <i class="fa fa-cog"></i> تنظیمات پخش
        </h6>
        
        <div class="row">
            <div class="col-md-6">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" 
                           id="{{ $prefix }}-video-autoplay" name="video_settings[autoplay]" value="1">
                    <label class="custom-control-label" for="{{ $prefix }}-video-autoplay">
                        پخش خودکار
                    </label>
                </div>
            </div>
            <div class="col-md-6">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" 
                           id="{{ $prefix }}-video-controls" name="video_settings[controls]" value="1" checked>
                    <label class="custom-control-label" for="{{ $prefix }}-video-controls">
                        نمایش کنترل‌ها
                    </label>
                </div>
            </div>
        </div>
        
        <div class="row mt-2">
            <div class="col-md-6">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" 
                           id="{{ $prefix }}-video-loop" name="video_settings[loop]" value="1">
                    <label class="custom-control-label" for="{{ $prefix }}-video-loop">
                        تکرار پخش
                    </label>
                </div>
            </div>
            <div class="col-md-6">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" 
                           id="{{ $prefix }}-video-muted" name="video_settings[muted]" value="1">
                    <label class="custom-control-label" for="{{ $prefix }}-video-muted">
                        بی‌صدا
                    </label>
                </div>
            </div>
        </div>

    </div>
</div>

<hr class="my-2">
<p class="text-muted small mb-2">
    <i class="fa fa-info-circle"></i> 
    توضیحات ویدیو را در تب زبان مربوطه وارد کنید.
</p>

{{-- JavaScript for managing video source type --}}
<script>
(function() {
    function initVideoSourceToggle() {
        const prefix = '{{ $prefix }}';
        const sourceSelect = document.getElementById(prefix + '-video-source-type');
        const urlSection = document.getElementById(prefix + '-video-url-section');
        const fileSection = document.getElementById(prefix + '-video-file-section');
        
        if (!sourceSelect || !urlSection || !fileSection) return;

        function toggleVideoSections() {
            if (sourceSelect.value === 'url') {
                urlSection.style.display = 'block';
                fileSection.style.display = 'none';
            } else {
                urlSection.style.display = 'none';
                fileSection.style.display = 'block';
            }
        }
        
        sourceSelect.addEventListener('change', toggleVideoSections);
        toggleVideoSections();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initVideoSourceToggle);
    } else {
        initVideoSourceToggle();
    }
})();
</script>
