@php
    $key = $setting->key;
    $type = $setting->getTypeEnum();
    $isTranslatable = (bool) $setting->is_translatable;

    $meta = [
        // --- General ---
        'site_name' => ['label' => 'نام وب‌سایت', 'icon' => 'dw-globe', 'help' => 'نام برند یا استودیو که در نوار عنوان و هدر استفاده می‌شود.'],
        'contact_phone' => ['label' => 'شماره تلفن تماس', 'icon' => 'dw-phone-call', 'help' => 'شماره تلفن یا خط مستقیم ارتباطی استودیو'],
        'contact_email' => ['label' => 'ایمیل تماس', 'icon' => 'dw-email', 'help' => 'پست الکترونیکی رسمی جهت تماس و مکاتبات'],
        'logo' => ['label' => 'لوگوی استودیو', 'icon' => 'dw-image', 'help' => 'لوگوی اصلی با فرمت PNG یا SVG و پس‌زمینه شفاف (حداکثر ۵ مگابایت)'],
        'favicon' => ['label' => 'فاوآیکون (Favicon)', 'icon' => 'dw-image', 'help' => 'آیکون تب مرورگر (فرمت‌های ICO, PNG, SVG)'],

        // --- Header ---
        'show_header_notice' => ['label' => 'نمایش نوار اعلان در بالای هدر', 'icon' => 'dw-eye', 'help' => 'آیا نوار اطلاعیه یا پیام ویژه در بالای سایت فعال باشد؟'],
        'header_notice_text' => ['label' => 'متن اعلان هدر', 'icon' => 'dw-chat-2', 'help' => 'متن اطلاعیه مهم یا پیام بالای سایت'],

        // --- Footer ---
        'footer_about_text' => ['label' => 'توضیحات درباره استودیو در پاورقی', 'icon' => 'dw-file-text', 'help' => 'متن معرفی کوتاه استودیو برگ در ستون درباره ما فوتر'],
        'social_instagram' => ['label' => 'آدرس اینستاگرام', 'icon' => 'dw-instagram', 'help' => 'لینک صفحه اینستاگرام استودیو (مثال: https://instagram.com/studiobarg)'],
        'social_linkedin' => ['label' => 'آدرس لینکدین', 'icon' => 'dw-linkedin', 'help' => 'لینک صفحه لینکدین استودیو'],
        'copyright_text' => ['label' => 'متن کپی‌رایت', 'icon' => 'dw-copyright', 'help' => 'متن حقوق نشر در پایین‌ترین بخش سایت'],

        // --- Homepage: Hero ---
        'hero_enabled' => ['label' => 'فعال بودن سکشن هیرو', 'icon' => 'dw-power', 'help' => 'نمایش یا عدم نمایش بخش هیرو در بالای صفحه اصلی'],
        'hero_badge' => ['label' => 'نشان / برچسب هیرو', 'icon' => 'dw-award', 'help' => 'متن نشان کوچک بالای تیتر اصلی هیرو (مثال: ۲۵+ سال تجربه)'],
        'hero_title' => ['label' => 'عنوان اصلی بخش هیرو', 'icon' => 'dw-star', 'help' => 'تیتر بزرگ و جذاب در بخش اصلی صفحه نخست'],
        'hero_subtitle' => ['label' => 'زیرعنوان / توضیحات هیرو', 'icon' => 'dw-edit-1', 'help' => 'توضیح کوتاه همراه با عنوان اصلی در صفحه نخست'],
        'hero_btn1_text' => ['label' => 'متن دکمه اول هیرو', 'icon' => 'dw-cursor-1', 'help' => 'متن دکمه اول (مثال: بیشتر بدانید)'],
        'hero_btn1_url' => ['label' => 'لینک دکمه اول هیرو', 'icon' => 'dw-link', 'help' => 'آدرس مقصد دکمه اول (مثال: #about یا یک صفحه اختصاصی)'],
        'hero_btn2_text' => ['label' => 'متن دکمه دوم هیرو', 'icon' => 'dw-cursor-1', 'help' => 'متن دکمه دوم (مثال: مشاهده خدمات)'],
        'hero_btn2_url' => ['label' => 'لینک دکمه دوم هیرو', 'icon' => 'dw-link', 'help' => 'آدرس مقصد دکمه دوم (مثال: #services)'],
        'hero_image' => ['label' => 'تصویر اصلی هیرو (کاراکتر/گرافیک)', 'icon' => 'dw-image', 'help' => 'تصویر گرافیکی یا کاراکتر سمت راست بخش هیرو'],
        'hero_background' => ['label' => 'تصویر پس‌زمینه هیرو', 'icon' => 'dw-image', 'help' => 'تصویر بک‌گراند سکشن اصلی صفحه نخست'],

        // --- Homepage: Services ---
        'show_services_section' => ['label' => 'فعال بودن سکشن خدمات', 'icon' => 'dw-power', 'help' => 'نمایش یا عدم نمایش سکشن معرفی خدمات در صفحه اصلی'],
        'services_badge' => ['label' => 'برچسب سکشن خدمات', 'icon' => 'dw-award', 'help' => 'متن نشان کوچک بالای عنوان خدمات'],
        'services_title' => ['label' => 'عنوان اصلی سکشن خدمات', 'icon' => 'dw-layout', 'help' => 'تیتر معرفی خدمات در صفحه نخست'],
        'services_description' => ['label' => 'توضیحات لید سکشن خدمات', 'icon' => 'dw-file-text', 'help' => 'پاراگراف توضیحات زیر عنوان اصلی در صفحه نخست'],
        'services_display_mode' => ['label' => 'روش انتخاب و نمایش خدمات در صفحه اصلی', 'icon' => 'dw-filter', 'help' => 'نمایش خودکار محبوب‌ترین خدمات (سرویس‌های شاخص) یا انتخاب دستی ۳ سرویس مشخص'],
        'services_selected_ids' => ['label' => 'انتخاب ۳ سرویس منتخب (برای حالت دستی)', 'icon' => 'dw-list3', 'help' => 'در صورت انتخاب حالت دستی، سرویس‌های مورد نظر برای ۳ جایگاه کارت را انتخاب کنید.'],

        // --- Homepage: About ---
        'about_enabled' => ['label' => 'فعال بودن سکشن درباره ما', 'icon' => 'dw-power', 'help' => 'نمایش یا عدم نمایش سکشن معرفی و درباره ما در صفحه اصلی'],
        'about_badge' => ['label' => 'برچسب بخش درباره ما', 'icon' => 'dw-award', 'help' => 'نشان کوچک بالای تیتر درباره ما'],
        'about_title' => ['label' => 'عنوان بخش درباره ما', 'icon' => 'dw-star', 'help' => 'تیتر اصلی معرفی استودیو'],
        'about_description' => ['label' => 'متن توضیحات درباره ما', 'icon' => 'dw-file-text', 'help' => 'توضیحات تکمیلی پیرامون رویکرد و توانمندی‌های استودیو'],
        'about_exp_years' => ['label' => 'تعداد سال‌های تجربه (عدد)', 'icon' => 'dw-calendar1', 'help' => 'عددی که در نشان تجربه نمایش می‌یابد (مثال: 25+)'],
        'about_exp_text' => ['label' => 'متن سال‌های تجربه', 'icon' => 'dw-chat-2', 'help' => 'عبارت مکمل (مثال: سال تجربه)'],
        'about_exp_badge' => ['label' => 'متن کادر اعتماد', 'icon' => 'dw-shield', 'help' => 'متن نشان اعتماد (مثال: مورد اعتماد بیش از ۱ میلیون نفر...)'],
        'about_stat1_value' => ['label' => 'مقدار آمار ۱', 'icon' => 'dw-analytics-1', 'help' => 'مثال: 98%'],
        'about_stat1_label' => ['label' => 'عنوان آمار ۱', 'icon' => 'dw-chat-2', 'help' => 'مثال: نرخ تبدیل متوسط'],
        'about_stat2_value' => ['label' => 'مقدار آمار ۲', 'icon' => 'dw-analytics-1', 'help' => 'مثال: 35M+'],
        'about_stat2_label' => ['label' => 'عنوان آمار ۲', 'icon' => 'dw-chat-2', 'help' => 'مثال: ترافیک تولید شده'],
        'about_stat3_value' => ['label' => 'مقدار آمار ۳', 'icon' => 'dw-analytics-1', 'help' => 'مثال: 97%'],
        'about_stat3_label' => ['label' => 'عنوان آمار ۳', 'icon' => 'dw-chat-2', 'help' => 'مثال: نظرات مثبت مشتریان'],
        'about_stat4_value' => ['label' => 'مقدار آمار ۴', 'icon' => 'dw-analytics-1', 'help' => 'مثال: 92%'],
        'about_stat4_label' => ['label' => 'عنوان آمار ۴', 'icon' => 'dw-chat-2', 'help' => 'مثال: اعضای حرفه‌ای تیم'],
        'about_btn_text' => ['label' => 'متن دکمه درباره ما', 'icon' => 'dw-cursor-1', 'help' => 'مثال: بیشتر درباره ما'],
        'about_btn_url' => ['label' => 'لینک دکمه درباره ما', 'icon' => 'dw-link', 'help' => 'مثال: #about یا صفحه درباره ما'],
        'about_image_1' => ['label' => 'تصویر اصلی بخش درباره ما', 'icon' => 'dw-image', 'help' => 'تصویر بزرگ سمت چپ سکشن درباره ما'],
        'about_image_2' => ['label' => 'تصویر دوم درباره ما (همپوشان)', 'icon' => 'dw-image', 'help' => 'تصویر کوچک‌تر همپوشان'],

        // --- Homepage: Team ---
        'team_enabled' => ['label' => 'فعال بودن سکشن تیم', 'icon' => 'dw-power', 'help' => 'نمایش یا عدم نمایش بلوک معرفی اعضای تیم'],
        'team_badge' => ['label' => 'برچسب بخش تیم', 'icon' => 'dw-award', 'help' => 'نشان کوچک بالای تیتر معرفی تیم'],
        'team_title' => ['label' => 'عنوان بخش معرفی تیم', 'icon' => 'dw-user1', 'help' => 'تیتر معرفی کادر متخصص استودیو'],

        // --- Homepage: Business Boost & Video ---
        'boost_enabled' => ['label' => 'فعال بودن سکشن رشد کسب‌وکار و ویدیو', 'icon' => 'dw-power', 'help' => 'نمایش یا عدم نمایش بخش دعوت به رشد و ویدیو'],
        'boost_title' => ['label' => 'عنوان بخش رشد کسب‌وکار', 'icon' => 'dw-star', 'help' => 'تیتر ترغیب‌کننده برای رشد و ارتقای بیزینس'],
        'boost_description' => ['label' => 'توضیحات بخش رشد کسب‌وکار', 'icon' => 'dw-file-text', 'help' => 'توضیحات ترغیب‌کننده پیرامون راه‌حل‌های استودیو'],
        'boost_btn_text' => ['label' => 'متن دکمه اقدام (CTA)', 'icon' => 'dw-cursor-1', 'help' => 'مثال: هم‌اکنون شروع کنید'],
        'boost_btn_url' => ['label' => 'لینک دکمه اقدام', 'icon' => 'dw-link', 'help' => 'مثال: #contact'],
        'boost_video_url' => ['label' => 'آدرس ویدیو', 'icon' => 'dw-video-player', 'help' => 'لینک ویدیوی پاپ‌آپ (یوتیوب، آپارات یا فایل مستقیم mp4)'],
        'boost_video_cover' => ['label' => 'تصویر کاور پخش ویدیو', 'icon' => 'dw-image', 'help' => 'تصویری که در پشت دکمه پخش ویدیو قرار می‌گیرد'],

        // --- Homepage: Working Process ---
        'process_enabled' => ['label' => 'فعال بودن سکشن فرآیند انجام کار', 'icon' => 'dw-power', 'help' => 'نمایش یا عدم نمایش گام‌های سه‌گانه فرآیند کار'],
        'process_badge' => ['label' => 'برچسب فرآیند کار', 'icon' => 'dw-award', 'help' => 'نشان کوچک بالای عنوان فرآیند کار'],
        'process_title' => ['label' => 'عنوان اصلی فرآیند کار', 'icon' => 'dw-flow', 'help' => 'تیتر تشریح مراحل انجام پروژه'],
        'process_step1_title' => ['label' => 'عنوان گام اول (۰۱)', 'icon' => 'dw-pin', 'help' => 'مثال: تحقیقات بازار و تحلیل نیازها'],
        'process_step1_desc' => ['label' => 'توضیحات گام اول', 'icon' => 'dw-file-text', 'help' => 'توضیح مرحله اول فرآیند'],
        'process_step2_title' => ['label' => 'عنوان گام دوم (۰۲)', 'icon' => 'dw-pin', 'help' => 'مثال: طراحی و بهینه‌سازی استراتژی'],
        'process_step2_desc' => ['label' => 'توضیحات گام دوم', 'icon' => 'dw-file-text', 'help' => 'توضیح مرحله دوم فرآیند'],
        'process_step3_title' => ['label' => 'عنوان گام سوم (۰۳)', 'icon' => 'dw-pin', 'help' => 'مثال: اجرای موفق پروژه'],
        'process_step3_desc' => ['label' => 'توضیحات گام سوم', 'icon' => 'dw-file-text', 'help' => 'توضیح مرحله سوم فرآیند'],
        'process_image' => ['label' => 'تصویر بخش فرآیند کار', 'icon' => 'dw-image', 'help' => 'تصویر گرافیکی سمت چپ مراحل کار'],

        // --- Homepage: Testimonials ---
        'testimonials_enabled' => ['label' => 'فعال بودن سکشن نظرات مشتریان', 'icon' => 'dw-power', 'help' => 'نمایش یا عدم نمایش نظرات کارفرمایان در صفحه نخست'],
        'testimonials_badge' => ['label' => 'برچسب نظرات مشتریان', 'icon' => 'dw-award', 'help' => 'نشان کوچک بالای نظرات مشتریان'],
        'testimonials_title' => ['label' => 'عنوان بخش نظرات مشتریان', 'icon' => 'dw-chat-1', 'help' => 'تیتر رضایت‌مندی کارفرمایان'],

        // --- Homepage: News & Blog ---
        'news_enabled' => ['label' => 'فعال بودن سکشن مقالات و وبلاگ', 'icon' => 'dw-power', 'help' => 'نمایش یا عدم نمایش مقالات اخیر در صفحه نخست'],
        'news_badge' => ['label' => 'برچسب بخش مقالات', 'icon' => 'dw-award', 'help' => 'نشان کوچک بالای مقالات وبلاگ'],
        'news_title' => ['label' => 'عنوان بخش مقالات', 'icon' => 'dw-newspaper', 'help' => 'تیتر بخش اخبار و مقالات استودیو'],
        'news_btn_text' => ['label' => 'متن دکمه مشاهده همه مقالات', 'icon' => 'dw-cursor-1', 'help' => 'مثال: مشاهده همه مقالات'],

        // --- Service: Grow Business Section ---
        'grow_sub_title' => ['label' => 'برچسب بالای بخش رشد کسب‌وکار', 'icon' => 'dw-award', 'help' => 'متن نشان بالای عنوان در سکشن رشد کسب‌وکار صفحه خدمات'],
        'grow_title' => ['label' => 'عنوان اصلی بخش رشد کسب‌وکار', 'icon' => 'dw-star', 'help' => 'تیتر اصلی بخش رشد کسب‌وکار در جزئیات خدمات'],
        'grow_description' => ['label' => 'توضیحات بخش رشد کسب‌وکار', 'icon' => 'dw-file-text', 'help' => 'پاراگراف توضیحی زیر عنوان بخش رشد کسب‌وکار'],
        'grow_stat_1_value' => ['label' => 'عدد شاخص اول (درصد)', 'icon' => 'dw-analytics-1', 'help' => 'مثال: 85'],
        'grow_stat_1_title' => ['label' => 'عنوان شاخص اول', 'icon' => 'dw-chat-2', 'help' => 'مثال: افزایش فروش'],
        'grow_stat_1_desc' => ['label' => 'توضیح شاخص اول', 'icon' => 'dw-edit-1', 'help' => 'توضیح کوتاه زیر عنوان شاخص اول'],
        'grow_stat_2_value' => ['label' => 'عدد شاخص دوم (درصد)', 'icon' => 'dw-analytics-1', 'help' => 'مثال: 15'],
        'grow_stat_2_title' => ['label' => 'عنوان شاخص دوم', 'icon' => 'dw-chat-2', 'help' => 'مثال: کاهش هزینه‌ها'],
        'grow_stat_2_desc' => ['label' => 'توضیح شاخص دوم', 'icon' => 'dw-edit-1', 'help' => 'توضیح کوتاه زیر عنوان شاخص دوم'],
    ];

    $meta = array_merge($meta, (array) config('settings.field_meta', []));
    $ltrKeys = array_merge([
        'contact_phone', 'contact_email', 'social_instagram', 'social_linkedin',
        'hero_btn1_url', 'hero_btn2_url', 'about_btn_url', 'boost_btn_url', 'boost_video_url',
        'about_exp_years', 'about_stat1_value', 'about_stat2_value', 'about_stat3_value', 'about_stat4_value',
    ], (array) config('settings.ltr_keys', []));

    $info = $meta[$key] ?? [
        'label' => ucwords(str_replace('_', ' ', $key)),
        'icon'  => 'dw-settings',
        'help'  => null,
    ];
    $isRawHtmlProtected = in_array($key, $rawHtmlKeys ?? [], true);
    $rawHtmlLocked = $isRawHtmlProtected && ! ($canManageRawHtml ?? false);
@endphp

<div class="setting-field-card mb-3 p-3 border rounded bg-white shadow-sm">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <label class="form-label font-weight-bold mb-0 text-dark">
            <i class="icon-copy dw {{ $info['icon'] }} text-primary me-2"></i>
            {{ $info['label'] }}
            <code class="text-muted ms-2" style="font-size: 0.78rem;">({{ $key }})</code>
        </label>
        <div>
            @if($isRawHtmlProtected)
                <span class="badge badge-warning text-dark me-1">
                    {{ $rawHtmlLocked ? __('settings::messages.super_admin_only') : __('settings::messages.raw_html_allowed') }}
                </span>
            @endif
            @if($isTranslatable)
                <span class="badge badge-info" title="چندزبانه (FA / EN)">
                    <i class="icon-copy dw dw-translate"></i> چندزبانه
                </span>
            @endif
            <span class="badge badge-light border text-secondary ms-1">
                {{ $type->value }}
            </span>
        </div>
    </div>

    @if($isTranslatable)
        {{-- Multilingual Inputs (Tabs for FA and EN) --}}
        <div class="lang-tabs-wrapper mt-2">
            <ul class="nav nav-pills mb-2" id="pills-tab-{{ $key }}" role="tablist">
                <li class="nav-item me-2">
                    <button class="nav-link active py-1 px-3 btn-sm" 
                            id="pills-fa-tab-{{ $key }}" 
                            data-toggle="pill" 
                            data-bs-toggle="pill" 
                            data-target="#pills-fa-{{ $key }}" 
                            data-bs-target="#pills-fa-{{ $key }}" 
                            type="button" 
                            role="tab">
                        🇮🇷 فارسی (FA)
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link py-1 px-3 btn-sm" 
                            id="pills-en-tab-{{ $key }}" 
                            data-toggle="pill" 
                            data-bs-toggle="pill" 
                            data-target="#pills-en-{{ $key }}" 
                            data-bs-target="#pills-en-{{ $key }}" 
                            type="button" 
                            role="tab">
                        🇬🇧 English (EN)
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="pills-tabContent-{{ $key }}">
                {{-- FA TAB --}}
                <div class="tab-pane fade show active" id="pills-fa-{{ $key }}" role="tabpanel">
                    @if($type === \Studiobarg\Settings\Domain\Enums\SettingType::TEXTAREA || $type === \Studiobarg\Settings\Domain\Enums\SettingType::RICH_TEXT)
                        <textarea name="settings[{{ $key }}][fa]" 
                                  rows="3" 
                                  class="form-control" 
                                  dir="rtl" 
                                  placeholder="{{ $info['label'] }} به زبان فارسی...">{{ old('settings.' . $key . '.fa', $setting->payload['fa'] ?? '') }}</textarea>
                    @else
                        <input type="text" 
                               name="settings[{{ $key }}][fa]" 
                               class="form-control" 
                               dir="rtl" 
                               value="{{ old('settings.' . $key . '.fa', $setting->payload['fa'] ?? '') }}" 
                               placeholder="{{ $info['label'] }} به زبان فارسی...">
                    @endif
                </div>

                {{-- EN TAB --}}
                <div class="tab-pane fade" id="pills-en-{{ $key }}" role="tabpanel">
                    @if($type === \Studiobarg\Settings\Domain\Enums\SettingType::TEXTAREA || $type === \Studiobarg\Settings\Domain\Enums\SettingType::RICH_TEXT)
                        <textarea name="settings[{{ $key }}][en]" 
                                  rows="3" 
                                  class="form-control" 
                                  dir="ltr" 
                                  placeholder="{{ $info['label'] }} in English...">{{ old('settings.' . $key . '.en', $setting->payload['en'] ?? '') }}</textarea>
                    @else
                        <input type="text" 
                               name="settings[{{ $key }}][en]" 
                               class="form-control" 
                               dir="ltr" 
                               value="{{ old('settings.' . $key . '.en', $setting->payload['en'] ?? '') }}" 
                               placeholder="{{ $info['label'] }} in English...">
                    @endif
                </div>
            </div>
        </div>

    @else
        {{-- Non-Translatable (Global) Inputs --}}
        @if($type === \Studiobarg\Settings\Domain\Enums\SettingType::IMAGE)
            @php
                $rawMediaUrl = ($mediaUrls[$key] ?? null)
                    ?: (is_array($setting->payload) ? ($setting->payload['url'] ?? $setting->payload['value'] ?? null) : null);
                $mediaUrl = (is_string($rawMediaUrl) && preg_match('#^(https?://|/)#i', trim($rawMediaUrl)) && ! str_starts_with(trim($rawMediaUrl), '//'))
                    ? trim($rawMediaUrl)
                    : null;
            @endphp

            <div class="image-setting-box p-3 bg-light rounded border">
                @if(!empty($mediaUrl))
                    <div class="mb-3 d-flex align-items-center gap-3">
                        <div class="current-image-preview p-1 border rounded bg-white" style="width: 140px; height: 100px; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                            <img src="{{ $mediaUrl }}" alt="{{ $info['label'] }}" class="img-fluid" style="max-height: 90px; object-fit: contain;">
                        </div>
                        <div>
                            <div class="text-success font-weight-bold mb-1">
                                <i class="icon-copy dw dw-checked"></i> تصویر فعلی ذخیره شده است
                            </div>
                            <a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-info">
                                <i class="icon-copy dw dw-eye"></i> مشاهده در سایز اصلی
                            </a>
                        </div>
                    </div>
                @else
                    <div class="mb-2 text-muted">
                        <i class="icon-copy dw dw-image"></i> تصویری آپلود نشده است.
                    </div>
                @endif

                <div class="mt-2">
                    <label class="form-label text-muted small">انتخاب تصویر جدید:</label>
                    <input type="file"
                           name="files[{{ $key }}]"
                           class="form-control"
                           accept="image/jpeg,image/png,image/webp,image/gif,image/x-icon">
                </div>
            </div>

        @elseif($key === 'services_display_mode')
            @php
                $currentMode = old('settings.' . $key, is_array($setting->payload) ? ($setting->payload['value'] ?? 'popular') : 'popular');
            @endphp
            <div class="mt-2">
                <select name="settings[{{ $key }}]" class="form-control custom-select" id="services_display_mode_select">
                    <option value="popular" {{ $currentMode === 'popular' ? 'selected' : '' }}>
                        🌟 محبوب‌ترین خدمات (سرویس‌های شاخص بر اساس اولویت)
                    </option>
                    <option value="manual" {{ $currentMode === 'manual' ? 'selected' : '' }}>
                        🎯 انتخاب دستی ۳ سرویس منتخب
                    </option>
                </select>
            </div>

        @elseif($key === 'services_selected_ids')
            @php
                $selectedIds = old('settings.' . $key, is_array($setting->payload) ? ($setting->payload['value'] ?? []) : []);
                if (is_string($selectedIds)) {
                    $selectedIds = json_decode($selectedIds, true) ?: [];
                }
                $allServicesList = $serviceOptions ?? [];
            @endphp
            <div class="mt-2 p-3 bg-light rounded border">
                <div class="row g-3">
                    @for($i = 0; $i < 3; $i++)
                        <div class="col-md-4">
                            <label class="form-label small text-muted font-weight-bold">
                                جایگاه {{ $i + 1 }} {{ $i === 0 ? '(کارت اول)' : ($i === 1 ? '(کارت دوم)' : '(کارت سوم)') }}:
                            </label>
                            <select name="settings[{{ $key }}][{{ $i }}]" class="form-control custom-select">
                                <option value="">-- انتخاب سرویس --</option>
                                @foreach($allServicesList as $srvOpt)
                                    @php
                                        $srvId = is_array($srvOpt) ? ($srvOpt['id'] ?? '') : ($srvOpt->id ?? '');
                                        $srvLabel = is_array($srvOpt) ? ($srvOpt['label'] ?? '') : ($srvOpt->title ?? '');
                                        $srvFeatured = is_array($srvOpt) ? (bool) ($srvOpt['featured'] ?? false) : (bool) ($srvOpt->is_featured ?? false);
                                        $isSelected = (string) ($selectedIds[$i] ?? '') === (string) $srvId;
                                    @endphp
                                    <option value="{{ $srvId }}" {{ $isSelected ? 'selected' : '' }}>
                                        {{ $srvLabel }} {{ $srvFeatured ? '⭐ (شاخص)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endfor
                </div>
            </div>

        @elseif($type === \Studiobarg\Settings\Domain\Enums\SettingType::BOOLEAN)
            @php
                $currentBool = filter_var(
                    old('settings.' . $key, is_array($setting->payload) ? ($setting->payload['value'] ?? false) : false),
                    FILTER_VALIDATE_BOOLEAN
                );
            @endphp
            <div class="mt-2">
                <select name="settings[{{ $key }}]" class="form-control custom-select">
                    <option value="1" {{ $currentBool ? 'selected' : '' }}>بله (فعال)</option>
                    <option value="0" {{ !$currentBool ? 'selected' : '' }}>خیر (غیرفعال)</option>
                </select>
            </div>

        @elseif($type === \Studiobarg\Settings\Domain\Enums\SettingType::TEXTAREA)
            <textarea name="settings[{{ $key }}]" 
                      rows="3" 
                      class="form-control" 
                      @if($rawHtmlLocked) disabled @endif
                      placeholder="{{ $info['label'] }}...">{{ old('settings.' . $key, is_array($setting->payload) ? ($setting->payload['value'] ?? '') : '') }}</textarea>

        @elseif($type === \Studiobarg\Settings\Domain\Enums\SettingType::RICH_TEXT)
            <textarea name="settings[{{ $key }}]" 
                      rows="4" 
                      class="form-control" 
                      @if($rawHtmlLocked) disabled @endif
                      placeholder="{{ $info['label'] }}...">{{ old('settings.' . $key, is_array($setting->payload) ? ($setting->payload['value'] ?? '') : '') }}</textarea>

        @else
            {{-- Default TEXT / URL / EMAIL --}}
            <input type="{{ $key === 'contact_email' ? 'email' : 'text' }}" 
                   name="settings[{{ $key }}]" 
                   class="form-control" 
                   @if($rawHtmlLocked) disabled @endif
                   dir="{{ in_array($key, $ltrKeys, true) ? 'ltr' : 'rtl' }}" 
                   value="{{ old('settings.' . $key, is_array($setting->payload) ? ($setting->payload['value'] ?? '') : '') }}" 
                   placeholder="{{ $info['label'] }}...">
        @endif
    @endif

    @if(!empty($info['help']))
        <small class="form-text text-muted mt-2 d-block">
            <i class="icon-copy dw dw-info me-1"></i> {{ $info['help'] }}
        </small>
    @endif
</div>
