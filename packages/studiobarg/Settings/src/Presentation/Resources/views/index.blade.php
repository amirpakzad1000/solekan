@extends(config('settings.admin_layout') ?? (view()->exists('Dashboard::master') ? 'Dashboard::master' : 'settings::layouts.standalone'))

@section('title', 'مدیریت تنظیمات استودیو برگ')

@push('style')
<style>
    .settings-admin-page {
        padding: 20px 0;
    }

    .settings-tabs-wrapper {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        margin-bottom: 25px;
        overflow: hidden;
    }

    .settings-tabs {
        border-bottom: 1px solid #edf2f7;
        padding: 8px 12px 0;
        background: #f8fafc;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .settings-tabs .nav-link {
        border: 1px solid transparent;
        border-top-left-radius: 8px;
        border-top-right-radius: 8px;
        padding: 12px 20px;
        color: #4a5568;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s ease;
    }

    .settings-tabs .nav-link:hover {
        color: #3182ce;
        background: rgba(49, 130, 206, 0.05);
    }

    .settings-tabs .nav-link.active {
        color: #3182ce;
        background: #fff;
        border-color: #e2e8f0 #e2e8f0 #fff;
        font-weight: 600;
        box-shadow: 0 -2px 5px rgba(0,0,0,0.02);
    }

    .settings-tabs .nav-link i {
        font-size: 1.15rem;
    }

    .settings-card {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        border: 1px solid #edf2f7;
    }

    .settings-card-header {
        padding: 20px 24px;
        border-bottom: 1px solid #edf2f7;
        background: #fdfdfd;
        border-top-left-radius: 12px;
        border-top-right-radius: 12px;
    }

    .settings-card-header h4 {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 600;
        color: #2d3748;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .settings-card-header p {
        margin: 6px 0 0;
        color: #718096;
        font-size: 0.88rem;
    }

    .settings-card-body {
        padding: 25px 24px;
    }

    .setting-field-card {
        background: #fcfdfe;
        border: 1px solid #e2e8f0 !important;
        border-radius: 8px;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .setting-field-card:hover {
        border-color: #cbd5e0 !important;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    }

    .lang-tabs-wrapper .nav-pills .nav-link {
        border-radius: 6px;
        font-size: 0.82rem;
        font-weight: 500;
        color: #4a5568;
        background: #edf2f7;
    }

    .lang-tabs-wrapper .nav-pills .nav-link.active {
        background: #3182ce;
        color: #fff;
    }

    .btn-save-settings {
        padding: 10px 26px;
        font-weight: 600;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #3182ce;
        border-color: #3182ce;
        color: #fff;
        transition: all 0.2s ease;
    }

    .btn-save-settings:hover {
        background: #2b6cb0;
        border-color: #2b6cb0;
        color: #fff;
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(49, 130, 206, 0.3);
    }

    /* Accordion Custom Styling */
    .section-accordion-card {
        border: 1px solid #e2e8f0;
        border-radius: 10px !important;
        margin-bottom: 16px;
        overflow: hidden;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.03);
    }

    .section-accordion-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0;
    }

    .section-accordion-btn {
        width: 100%;
        text-align: right;
        padding: 16px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        color: #2d3748;
        font-weight: 600;
        text-decoration: none !important;
        background: transparent;
        border: none;
    }

    .section-accordion-btn:hover {
        background: #edf2f7;
        color: #3182ce;
    }

    .section-accordion-btn .accordion-icon {
        transition: transform 0.2s ease;
    }

    .section-accordion-btn[aria-expanded="true"] .accordion-icon {
        transform: rotate(180deg);
    }

    .section-accordion-body {
        padding: 20px;
        background: #ffffff;
    }
</style>
@endpush

@section('content')
<div class="settings-admin-page">
    <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h3 text-dark font-weight-bold mb-1">
                <i class="icon-copy dw dw-settings text-primary me-2"></i>
                تنظیمات سیستم استودیو برگ
            </h2>
            <p class="text-muted mb-0">پیکربندی اطلاعات عمومی، سربرگ، پاورقی و سکشن‌های صفحه اصلی</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="icon-copy dw dw-checked me-2"></i>
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" data-bs-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="icon-copy dw dw-warning me-2"></i>
            <strong>خطا در اعتبارسنجی:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" data-bs-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    @php
        $defaultGroupMeta = [
            'general' => [
                'title'    => 'تنظیمات عمومی',
                'subtitle' => 'اطلاعات برند، راه‌های تماس رسمی، لوگو و فاوآیکون استودیو',
                'icon'     => 'dw-globe',
            ],
            'header' => [
                'title'    => 'سربرگ (Header)',
                'subtitle' => 'پیام‌های بالای هدر و اعلان‌های اطلاع‌رسانی',
                'icon'     => 'dw-layout',
            ],
            'footer' => [
                'title'    => 'پاورقی (Footer)',
                'subtitle' => 'متن درباره استودیو، شبکه‌های اجتماعی و کپی‌رایت',
                'icon'     => 'dw-browser',
            ],
            'homepage' => [
                'title'    => 'صفحه اصلی (Homepage)',
                'subtitle' => 'مدیریت سکشن به سکشن صفحه نخست با آکاردئون‌های جمع‌شونده',
                'icon'     => 'dw-home',
            ],
            'service' => [
                'title'    => 'خدمات (Service)',
                'subtitle' => 'متن‌ها و آمارهای بخش رشد کسب‌وکار در صفحه جزئیات خدمات',
                'icon'     => 'dw-briefcase',
            ],
        ];
        $configuredGroups = (array) config('settings.groups', []);
        $configuredGroupMeta = (array) config('settings.group_meta', []);

        $groups = [];
        $groupKeys = $configuredGroups !== [] ? array_keys($configuredGroups) : array_keys($defaultGroupMeta);
        foreach ($groupKeys as $grpKey) {
            $grpKey = (string) $grpKey;
            $baseMeta = $defaultGroupMeta[$grpKey] ?? [
                'title'    => (string) ($configuredGroups[$grpKey] ?? ucfirst($grpKey)),
                'subtitle' => 'تنظیمات بخش ' . ($configuredGroups[$grpKey] ?? $grpKey),
                'icon'     => 'dw-settings2',
            ];
            $customMeta = is_array($configuredGroupMeta[$grpKey] ?? null) ? $configuredGroupMeta[$grpKey] : [];
            $groups[$grpKey] = array_merge($baseMeta, $customMeta);
        }

        $homepageSections = [
            'hero' => [
                'title'       => 'سکشن هیرو (Hero Section)',
                'subtitle'    => 'تیتر، زیرعنوان، دکمه‌های فراخوان، نشان تجربه و تصاویر هیرو',
                'icon'        => 'dw-star',
                'enabled_key' => 'hero_enabled',
                'keys'        => ['hero_enabled', 'hero_badge', 'hero_title', 'hero_subtitle', 'hero_btn1_text', 'hero_btn1_url', 'hero_btn2_text', 'hero_btn2_url', 'hero_image', 'hero_background'],
            ],
            'services' => [
                'title'       => 'سکشن خدمات (Services)',
                'subtitle'    => 'نحوه انتخاب (محبوب‌ترین یا دستی)، نشان و تیتر معرفی خدمات استودیو',
                'icon'        => 'dw-layout',
                'enabled_key' => 'show_services_section',
                'keys'        => ['show_services_section', 'services_badge', 'services_title', 'services_description', 'services_display_mode', 'services_selected_ids'],
            ],
            'about' => [
                'title'       => 'سکشن درباره ما (About Us)',
                'subtitle'    => 'معرفی استودیو، نشان تجربه، آمارهای کلیدی (۴ شمارنده)، دکمه و تصاویر',
                'icon'        => 'dw-user1',
                'enabled_key' => 'about_enabled',
                'keys'        => [
                    'about_enabled', 'about_badge', 'about_title', 'about_description',
                    'about_exp_years', 'about_exp_text', 'about_exp_badge',
                    'about_stat1_value', 'about_stat1_label',
                    'about_stat2_value', 'about_stat2_label',
                    'about_stat3_value', 'about_stat3_label',
                    'about_stat4_value', 'about_stat4_label',
                    'about_btn_text', 'about_btn_url',
                    'about_image_1', 'about_image_2',
                ],
            ],
            'team' => [
                'title'       => 'سکشن تیم (Team)',
                'subtitle'    => 'وضعیت نمایش، نشان و عنوان بخش معرفی اعضای تیم',
                'icon'        => 'dw-users',
                'enabled_key' => 'team_enabled',
                'keys'        => ['team_enabled', 'team_badge', 'team_title'],
            ],
            'boost' => [
                'title'       => 'سکشن رشد کسب‌وکار و ویدیو (Business Boost & Video)',
                'subtitle'    => 'تیتر انگیزشی، توضیحات، دکمه اقدام، لینک و کاور ویدیوی معرفی',
                'icon'        => 'dw-video-player',
                'enabled_key' => 'boost_enabled',
                'keys'        => ['boost_enabled', 'boost_title', 'boost_description', 'boost_btn_text', 'boost_btn_url', 'boost_video_url', 'boost_video_cover'],
            ],
            'process' => [
                'title'       => 'سکشن فرآیند انجام کار (Working Process)',
                'subtitle'    => 'مراحل سه‌گانه انجام پروژه (تحقیقات، طراحی و اجرا) و تصویر کناری',
                'icon'        => 'dw-flow',
                'enabled_key' => 'process_enabled',
                'keys'        => [
                    'process_enabled', 'process_badge', 'process_title',
                    'process_step1_title', 'process_step1_desc',
                    'process_step2_title', 'process_step2_desc',
                    'process_step3_title', 'process_step3_desc',
                    'process_image',
                ],
            ],
            'testimonials' => [
                'title'       => 'سکشن نظرات مشتریان (Testimonials)',
                'subtitle'    => 'وضعیت نمایش، نشان و عنوان بخش نظرات کارفرمایان',
                'icon'        => 'dw-chat-1',
                'enabled_key' => 'testimonials_enabled',
                'keys'        => ['testimonials_enabled', 'testimonials_badge', 'testimonials_title'],
            ],
            'news' => [
                'title'       => 'سکشن اخبار و مقالات (News & Blog)',
                'subtitle'    => 'وضعیت نمایش، نشان، عنوان و دکمه مشاهده مقالات وبلاگ',
                'icon'        => 'dw-newspaper',
                'enabled_key' => 'news_enabled',
                'keys'        => ['news_enabled', 'news_badge', 'news_title', 'news_btn_text'],
            ],
        ];
    @endphp

    {{-- Main Tabs Navigation --}}
    <div class="settings-tabs-wrapper">
        <ul class="nav nav-tabs settings-tabs" id="settingsMainTabs" role="tablist">
            @foreach($groups as $grpKey => $grpMeta)
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === $grpKey ? 'active' : '' }}" 
                       id="tab-btn-{{ $grpKey }}" 
                       data-toggle="tab" 
                       data-bs-toggle="tab" 
                       href="#tab-content-{{ $grpKey }}" 
                       role="tab">
                        <i class="icon-copy dw {{ $grpMeta['icon'] }}"></i>
                        <span>{{ $grpMeta['title'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

    {{-- Tabs Content --}}
    <div class="tab-content settings-tab-content">
        @foreach($groups as $grpKey => $grpMeta)
            <div class="tab-pane fade {{ $activeTab === $grpKey ? 'show active' : '' }}" 
                 id="tab-content-{{ $grpKey }}" 
                 role="tabpanel">
                
                <div class="settings-card mb-4">
                    <div class="settings-card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h4>
                                <i class="icon-copy dw {{ $grpMeta['icon'] }} text-primary"></i>
                                {{ $grpMeta['title'] }}
                            </h4>
                            <p>{{ $grpMeta['subtitle'] }}</p>
                        </div>
                    </div>

                    <div class="settings-card-body">
                        <form action="{{ route(config('settings.route_name_prefix', 'settings.') . 'group.update', $grpKey) }}" 
                              method="POST" 
                              enctype="multipart/form-data" 
                              class="settings-group-form" 
                              id="form-{{ $grpKey }}">
                            @csrf

                            @if($grpKey === 'homepage')
                                {{-- Homepage Sections Organized in Accordion --}}
                                @php
                                    $homepageGroupSettings = $settingsByGroup->get('homepage', collect())->keyBy('key');
                                @endphp

                                <div class="accordion custom-accordion" id="homepageAccordion">
                                    @foreach($homepageSections as $secKey => $secMeta)
                                        @php
                                            $enabledSetting = $homepageGroupSettings->get($secMeta['enabled_key']);
                                            $isEnabled = $enabledSetting ? filter_var($enabledSetting->getValue(), FILTER_VALIDATE_BOOLEAN) : true;
                                        @endphp

                                        <div class="card section-accordion-card">
                                            <div class="card-header section-accordion-header" id="heading-{{ $secKey }}">
                                                <button class="btn section-accordion-btn collapsed" 
                                                        type="button" 
                                                        data-toggle="collapse" 
                                                        data-bs-toggle="collapse" 
                                                        data-target="#collapse-{{ $secKey }}" 
                                                        data-bs-target="#collapse-{{ $secKey }}" 
                                                        aria-expanded="false" 
                                                        aria-controls="collapse-{{ $secKey }}">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <i class="icon-copy dw {{ $secMeta['icon'] }} text-primary font-weight-bold" style="font-size: 1.25rem;"></i>
                                                        <span class="font-weight-bold">{{ $secMeta['title'] }}</span>
                                                        <span class="badge {{ $isEnabled ? 'badge-success' : 'badge-secondary' }} ms-2">
                                                            {{ $isEnabled ? 'فعال' : 'غیرفعال' }}
                                                        </span>
                                                    </div>
                                                    <div class="d-flex align-items-center">
                                                        <small class="text-muted me-3 d-none d-md-inline">{{ $secMeta['subtitle'] }}</small>
                                                        <i class="icon-copy dw dw-down-arrow-2 accordion-icon"></i>
                                                    </div>
                                                </button>
                                            </div>

                                            <div id="collapse-{{ $secKey }}" 
                                                 class="collapse" 
                                                 aria-labelledby="heading-{{ $secKey }}" 
                                                 data-parent="#homepageAccordion" 
                                                 data-bs-parent="#homepageAccordion">
                                                <div class="card-body section-accordion-body">
                                                    @foreach($secMeta['keys'] as $settingKey)
                                                        @if($setting = $homepageGroupSettings->get($settingKey))
                                                            @include('settings::partials._input', [
                                                                'setting' => $setting,
                                                                'mediaUrls' => $mediaUrls ?? [],
                                                                'serviceOptions' => $serviceOptions ?? [],
                                                                'rawHtmlKeys' => $rawHtmlKeys ?? [],
                                                                'canManageRawHtml' => $canManageRawHtml ?? false,
                                                            ])
                                                        @endif
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                            @else
                                {{-- Standard Tab Fields List --}}
                                <div class="settings-fields-list">
                                    @forelse($settingsByGroup->get($grpKey, collect()) as $setting)
                                        @include('settings::partials._input', [
                                            'setting' => $setting,
                                            'mediaUrls' => $mediaUrls ?? [],
                                            'serviceOptions' => $serviceOptions ?? [],
                                            'rawHtmlKeys' => $rawHtmlKeys ?? [],
                                            'canManageRawHtml' => $canManageRawHtml ?? false,
                                        ])
                                    @empty
                                        <div class="alert alert-light text-center py-4">
                                            <i class="icon-copy dw dw-info text-muted me-1"></i>
                                            تنظیمی برای این گروه ثبت نشده است.
                                        </div>
                                    @endforelse
                                </div>
                            @endif

                            @if($settingsByGroup->has($grpKey) && $settingsByGroup->get($grpKey)->isNotEmpty())
                                <div class="form-actions d-flex justify-content-end mt-4 pt-3 border-top">
                                    <button type="submit" class="btn btn-save-settings">
                                        <i class="icon-copy dw dw-diskette"></i>
                                        ذخیره تغییرات {{ $grpMeta['title'] }}
                                    </button>
                                </div>
                            @endif
                        </form>
                    </div>
                </div>

            </div>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Automatically switch tabs and preserve selection in URL query param
        const tabLinks = document.querySelectorAll('#settingsMainTabs a[data-toggle="tab"], #settingsMainTabs a[data-bs-toggle="tab"]');
        tabLinks.forEach(link => {
            link.addEventListener('shown.bs.tab', function (e) {
                const targetId = e.target.getAttribute('href').replace('#tab-content-', '');
                if (history.pushState) {
                    const newurl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?tab=' + targetId;
                    window.history.pushState({path: newurl}, '', newurl);
                }
            });
        });

        // AJAX Form Submission Support
        const forms = document.querySelectorAll('.settings-group-form');
        forms.forEach(form => {
            form.addEventListener('submit', function (e) {
                const submitBtn = this.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> در حال ذخیره...';
                }
            });
        });
    });
</script>
@endpush
