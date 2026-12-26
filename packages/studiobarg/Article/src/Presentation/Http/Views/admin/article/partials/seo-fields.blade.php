            <!-- بخش SEO -->
            @php
                $seo = $seoFa ?? ($article?->seoMetas?->firstWhere('locale', 'fa') ?? $article?->seoMeta);
            @endphp
            <div class="pd-20 card-box mb-30" style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.1);">
                <div class="clearfix mb-20">
                    <div class="d-flex align-items-center">
                        <div class="bg-white rounded-circle p-3 shadow-sm" style="width: 55px; height: 55px; display: flex; align-items: center; justify-content: center; margin-left: 15px;">
                            <i class="icon-copy dw dw-search" style="color: #667eea; font-size: 24px;"></i>
                        </div>
                        <div>
                            <h5 class="mb-1" style="color: #2c3e50; font-weight: 600;">بهینه‌سازی موتورهای جستجو (SEO)</h5>
                            <p class="mb-0 text-muted small">اطلاعات SEO برای بهبود رتبه در گوگل</p>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Meta Title -->
                    <div class="col-md-12 mb-20">
                        <div class="bg-white p-3 rounded shadow-sm" style="border: 1px solid #e0e6ed; transition: all 0.3s;">
                            <label class="weight-600 mb-2 d-flex align-items-center">
                                <i class="icon-copy dw dw-edit-file text-primary mr-2"></i>
                                عنوان سئو (Meta Title)
                                <span class="badge badge-pill badge-secondary ml-2" style="font-size: 10px;">اختیاری</span>
                            </label>
                            <input type="text" name="seo_meta_title" class="form-control"
                                   placeholder="اگر خالی بماند، از عنوان مقاله استفاده می‌شود"
                                   value="{{ old('seo_meta_title', $seo?->meta_title ?? $translationFa?->seo_title ?? '') }}"
                                   maxlength="60"
                                   style="border-radius: 8px;">
                            <div class="d-flex justify-content-between mt-1">
                                <small class="text-muted"><i class="icon-copy dw dw-info mr-1"></i>حداکثر 60 کاراکتر</small>
                                <small class="text-muted"><strong class="seo-char-counter" data-max="60">0 / 60</strong></small>
                            </div>
                        </div>
                    </div>

                    <!-- Meta Description -->
                    <div class="col-md-12 mb-20">
                        <div class="bg-white p-3 rounded shadow-sm" style="border: 1px solid #e0e6ed; transition: all 0.3s;">
                            <label class="weight-600 mb-2 d-flex align-items-center">
                                <i class="icon-copy dw dw-file text-success mr-2"></i>
                                توضیحات سئو (Meta Description)
                                <span class="badge badge-pill badge-secondary ml-2" style="font-size: 10px;">اختیاری</span>
                            </label>
                            <textarea name="seo_meta_description" class="form-control" rows="3"
                                      placeholder="توضیحات کوتاه برای نمایش در نتایج گوگل..."
                                      maxlength="160"
                                      style="border-radius: 8px; resize: none;">{{ old('seo_meta_description', $seo?->meta_description ?? $translationFa?->seo_description ?? '') }}</textarea>
                            <div class="d-flex justify-content-between mt-1">
                                <small class="text-muted"><i class="icon-copy dw dw-info mr-1"></i>حداکثر 160 کاراکتر</small>
                                <small class="text-muted"><strong class="seo-char-counter" data-max="160">0 / 160</strong></small>
                            </div>
                        </div>
                    </div>

                    <!-- Robots -->
                    <div class="col-md-12 mb-20">
                        <div class="bg-white p-3 rounded shadow-sm" style="border: 1px solid #e0e6ed; transition: all 0.3s;">
                            <label class="weight-600 mb-2 d-flex align-items-center">
                                <i class="icon-copy dw dw-settings text-warning mr-2"></i>
                                نمایش در موتورهای جستجو
                            </label>
                            <select name="seo_robots" class="custom-select form-control" style="border-radius: 8px;">
                                <option value="index,follow" {{ old('seo_robots', $seo?->robots ?? 'index,follow') == 'index,follow' ? 'selected' : '' }}>
                                    ✓ نمایش در گوگل (index, follow)
                                </option>
                                <option value="index,nofollow" {{ old('seo_robots', $seo?->robots) == 'index,nofollow' ? 'selected' : '' }}>
                                    نمایش بدون دنبال کردن لینک‌ها
                                </option>
                                <option value="noindex,follow" {{ old('seo_robots', $seo?->robots) == 'noindex,follow' ? 'selected' : '' }}>
                                    عدم نمایش + دنبال کردن لینک‌ها (noindex, follow)
                                </option>
                                <option value="noindex,nofollow" {{ old('seo_robots', $seo?->robots) == 'noindex,nofollow' ? 'selected' : '' }}>
                                    ✗ عدم نمایش (noindex, nofollow)
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Canonical URL -->
                    <div class="col-md-12 mb-20">
                        <div class="bg-white p-3 rounded shadow-sm" style="border: 1px solid #e0e6ed; transition: all 0.3s;">
                            <label class="weight-600 mb-2 d-flex align-items-center">
                                <i class="icon-copy dw dw-right-arrow-2 text-danger mr-2"></i>
                                آدرس Canonical
                                <span class="badge badge-pill badge-warning ml-2" style="font-size: 10px;">پیشرفته</span>
                            </label>
                            <input type="url" name="seo_canonical_url" class="form-control"
                                   placeholder="https://example.com/property/..."
                                   value="{{ old('seo_canonical_url', $seo?->canonical ?? '') }}"
                                   style="border-radius: 8px; direction: ltr; text-align: left;">
                            <small class="text-muted d-block mt-1">
                                <i class="icon-copy dw dw-info mr-1"></i>برای جلوگیری از محتوای تکراری - خودکار تنظیم می‌شود
                            </small>
                        </div>
                    </div>
                </div>
            </div>
