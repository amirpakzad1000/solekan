@php
    $heroFa = $service->exists ? $service->heroDataForLocale('fa') : [];
    $heroEn = $service->exists ? $service->heroDataForLocale('en') : [];

    $heroLocales = [
        'fa' => [
            'label' => 'محتوای هیرو (فارسی)',
            'dir'   => 'rtl',
            'data'  => $heroFa,
            'ph'    => [
                'badge'          => 'مثال: راهکارهای تخصصی',
                'title'          => 'عنوان جذاب بخش هیرو (در صورت خالی بودن، عنوان سرویس نمایش داده می‌شود)',
                'description'    => 'توضیح کوتاه معرفی سرویس در بخش هیرو...',
                'features_text'  => "هر ویژگی را در یک خط بنویسید:\nتحلیل و طراحی اختصاصی\nپشتیبانی و بهینه‌سازی مداوم\nگزارش‌دهی شفاف و نتیجه‌محور",
                'button_text'    => 'مثال: درخواست مشاوره',
                'button_link'    => 'مثال: /fa/contact',
                'stats_title'    => 'مثال: مورد اعتماد کسب‌وکارهای پیشرو',
                'stats_number'   => 'مثال: +25',
                'stats_subtitle' => 'مثال: سال تجربه تخصصی',
            ],
        ],
        'en' => [
            'label' => 'Hero Content (English)',
            'dir'   => 'ltr',
            'data'  => $heroEn,
            'ph'    => [
                'badge'          => 'e.g. Problem Solutions',
                'title'          => 'Hero headline (falls back to Service title if empty)',
                'description'    => 'Lead description for the service hero section...',
                'features_text'  => "One bullet point per line:\nConnect with leads effortlessly\nFast turnaround & measurable ROI\nDedicated expert support",
                'button_text'    => 'e.g. Request Consultation',
                'button_link'    => 'e.g. /en/contact',
                'stats_title'    => 'e.g. Trusted by 1M+ people around the globe',
                'stats_number'   => 'e.g. 25+',
                'stats_subtitle' => 'e.g. Years Of Experience',
            ],
        ],
    ];
@endphp

<div class="tab-pane fade" id="hero_tab">
    <div class="pd-20">
        <div class="row">
            @foreach($heroLocales as $loc => $cfg)
                @php($d = $cfg['data'])
                <div class="col-lg-6 mb-3">
                    <div class="card h-100">
                        <div class="card-header">
                            <strong>{{ $cfg['label'] }}</strong>
                        </div>
                        <div class="card-body" dir="{{ $cfg['dir'] }}">
                            <div class="form-group">
                                <label>نشان / زیرعنوان بالا (Badge)</label>
                                <input type="text"
                                       name="translations[{{ $loc }}][hero][badge]"
                                       class="form-control"
                                       value="{{ old("translations.{$loc}.hero.badge", $d['badge'] ?? '') }}"
                                       placeholder="{{ $cfg['ph']['badge'] }}">
                            </div>

                            <div class="form-group">
                                <label>عنوان اصلی هیرو (Title)</label>
                                <input type="text"
                                       name="translations[{{ $loc }}][hero][title]"
                                       class="form-control"
                                       value="{{ old("translations.{$loc}.hero.title", $d['title'] ?? '') }}"
                                       placeholder="{{ $cfg['ph']['title'] }}">
                            </div>

                            <div class="form-group">
                                <label>توضیحات کوتاه هیرو (Lead Text)</label>
                                <textarea name="translations[{{ $loc }}][hero][description]"
                                          rows="3"
                                          class="form-control"
                                          placeholder="{{ $cfg['ph']['description'] }}">{{ old("translations.{$loc}.hero.description", $d['description'] ?? '') }}</textarea>
                            </div>

                            <div class="form-group">
                                <label>موارد چک‌لیست هیرو (هر مورد در یک سطر)</label>
                                <textarea name="translations[{{ $loc }}][hero][features_text]"
                                          rows="3"
                                          class="form-control"
                                          placeholder="{{ $cfg['ph']['features_text'] }}">{{ old("translations.{$loc}.hero.features_text", $d['features_text'] ?? implode("\n", (array) ($d['features'] ?? []))) }}</textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label>متن دکمه (CTA)</label>
                                    <input type="text"
                                           name="translations[{{ $loc }}][hero][button_text]"
                                           class="form-control"
                                           value="{{ old("translations.{$loc}.hero.button_text", $d['button_text'] ?? '') }}"
                                           placeholder="{{ $cfg['ph']['button_text'] }}">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label>لینک دکمه (URL)</label>
                                    <input type="text"
                                           name="translations[{{ $loc }}][hero][button_link]"
                                           class="form-control"
                                           dir="ltr"
                                           value="{{ old("translations.{$loc}.hero.button_link", $d['button_link'] ?? '') }}"
                                           placeholder="{{ $cfg['ph']['button_link'] }}">
                                </div>
                            </div>

                            <hr>
                            <div class="row">
                                <div class="col-md-5 form-group mb-md-0">
                                    <label>متن کارت آمار</label>
                                    <input type="text"
                                           name="translations[{{ $loc }}][hero][stats_title]"
                                           class="form-control"
                                           value="{{ old("translations.{$loc}.hero.stats_title", $d['stats_title'] ?? '') }}"
                                           placeholder="{{ $cfg['ph']['stats_title'] }}">
                                </div>
                                <div class="col-md-3 form-group mb-md-0">
                                    <label>عدد شاخص</label>
                                    <input type="text"
                                           name="translations[{{ $loc }}][hero][stats_number]"
                                           class="form-control"
                                           dir="ltr"
                                           value="{{ old("translations.{$loc}.hero.stats_number", $d['stats_number'] ?? '') }}"
                                           placeholder="{{ $cfg['ph']['stats_number'] }}">
                                </div>
                                <div class="col-md-4 form-group mb-0">
                                    <label>برچسب زیر عدد</label>
                                    <input type="text"
                                           name="translations[{{ $loc }}][hero][stats_subtitle]"
                                           class="form-control"
                                           value="{{ old("translations.{$loc}.hero.stats_subtitle", $d['stats_subtitle'] ?? '') }}"
                                           placeholder="{{ $cfg['ph']['stats_subtitle'] }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card mt-2">
            <div class="card-header">
                <strong>تصاویر بخش هیرو (Hero Showcase Images)</strong>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <x-media-selector
                            name="hero_image_id"
                            id="service_hero_image_id"
                            label="تصویر اصلی هیرو"
                            collection="services"
                            button-text="انتخاب تصویر اصلی هیرو"
                            :value="old('hero_image_id', $service->hero_image_id ?? null)"
                            :preview-url="$service->hero_image_url ?? null"
                        />
                        <small class="form-text text-muted">در صورت خالی بودن، از بنر یا تصویر شاخص سرویس استفاده می‌شود.</small>
                    </div>
                    <div class="col-md-4">
                        <x-media-selector
                            name="hero_image_2_id"
                            id="service_hero_image_2_id"
                            label="تصویر دوم هیرو (اختیاری - کلاژ)"
                            collection="services"
                            button-text="انتخاب تصویر دوم هیرو"
                            :value="old('hero_image_2_id', $service->hero_image_2_id ?? null)"
                            :preview-url="$service->hero_image_2_url ?? null"
                        />
                    </div>
                    <div class="col-md-4">
                        <x-media-selector
                            name="hero_image_3_id"
                            id="service_hero_image_3_id"
                            label="تصویر سوم هیرو (اختیاری - کلاژ)"
                            collection="services"
                            button-text="انتخاب تصویر سوم هیرو"
                            :value="old('hero_image_3_id', $service->hero_image_3_id ?? null)"
                            :preview-url="$service->hero_image_3_url ?? null"
                        />
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
