@extends('Dashboard::master')

@section('title', 'گزارش سلامت مقاله')

@section('content')
    @php
        $checkLabels = [
            'title' => ['عنوان مقاله', 'عنوان مشخص در زبان انتخابی ثبت کنید.'],
            'body' => ['متن مقاله', 'وجود محتوای متنی قابل خواندن؛ شمار واژه‌ها تقریبی است.'],
            'translation' => ['آمادگی ترجمه', 'ترجمه را بررسی و در وضعیت آماده قرار دهید.'],
            'meta_title' => ['عنوان متای ذخیره‌شده', 'عنوان متا را در حدود محدودیت ۶۰ کاراکتری پروژه تنظیم کنید.'],
            'meta_description' => ['توضیح متای ذخیره‌شده', 'توضیح مفید و مشخص در حدود محدودیت ۱۶۰ کاراکتری پروژه ثبت کنید.'],
            'excerpt' => ['خلاصه مقاله', 'خلاصه‌ای مستقل برای معرفی مقاله بنویسید.'],
            'structure' => ['ساختار محتوایی', 'از H1 اضافی پرهیز کنید و متن طولانی را با H2 تا H4 بخش‌بندی کنید.'],
            'contextual_links' => ['لینک داخلی در متن', 'در صورت ارتباط واقعی، به یک صفحه مفید سایت لینک بدهید.'],
        ];
        $reasonLabels = [
            'shared_tags' => 'برچسب مشترک',
            'shared_services' => 'خدمت مشترک ثبت‌شده',
            'shared_category' => 'دسته‌بندی مشترک',
            'related_content' => 'رابطه محتوایی موجود',
        ];
        $kindLabels = ['article' => 'مقاله', 'service' => 'خدمت', 'portfolio' => 'نمونه‌کار'];
    @endphp
    <div class="pd-20 card-box mb-30">
        <div class="d-flex flex-wrap justify-content-between align-items-start">
            <div>
                <h4 class="text-blue h4 mb-2">گزارش سلامت مقاله</h4>
                <p class="mb-2" dir="{{ $locale === 'fa' ? 'rtl' : 'ltr' }}">{{ $report->title ?: 'ترجمه در زبان انتخابی موجود نیست' }}</p>
            </div>
            <div class="mb-2">
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.articles.health.index', ['language' => $locale]) }}">بازگشت به گزارش‌ها</a>
                @can('update', $article)
                    <a class="btn btn-sm btn-primary" href="{{ route('admin.articles.edit', $article->id) }}">ویرایش مقاله</a>
                @endcan
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center">
            @foreach(['fa' => 'فارسی', 'en' => 'English'] as $language => $label)
                <a class="btn btn-sm {{ $locale === $language ? 'btn-primary' : 'btn-outline-primary' }} mr-2 mt-2"
                   href="{{ route('admin.articles.health.show', ['article' => $article->id, 'language' => $language]) }}"
                   @if($locale === $language) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
            <small class="text-muted mt-2">فقط نسخه ذخیره‌شده تحلیل می‌شود؛ تغییرات ذخیره‌نشده در ویرایشگر در گزارش لحاظ نمی‌شوند.</small>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-7">
            <div class="pd-20 card-box mb-30">
                <h5 class="h5 mb-3">چک‌لیست کیفیت محتوا</h5>
                @if($report->score !== null)
                    <div class="d-flex align-items-center mb-2">
                        <strong class="h3 mb-0" dir="ltr">{{ $report->score }}/100</strong>
                        <span class="text-muted ml-2">امتیاز تحریریه</span>
                    </div>
                    <progress class="w-100 mb-3" aria-label="امتیاز چک‌لیست" max="100" value="{{ $report->score }}">{{ $report->score }}/100</progress>
                @else
                    <div class="alert alert-warning">تحلیل متن کامل نشد. برای جلوگیری از نمایش امتیاز نادرست، امتیاز کل محاسبه نشده است.</div>
                @endif
                <p class="text-muted">این امتیاز فقط کامل بودن چک‌لیست را نشان می‌دهد؛ مقاله کوتاه یا فاقد لینک لزوماً نامناسب نیست و امتیاز، پیش‌بینی رتبه گوگل نیست.</p>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>معیار</th><th>امتیاز ممکن</th><th>نتیجه</th></tr></thead>
                        <tbody>
                            @foreach($report->checks as $check)
                                <tr>
                                    <td>
                                        <strong>{{ $checkLabels[$check['key']][0] }}</strong>
                                        @if($check['passed'] !== true)
                                            <small class="d-block text-muted">{{ $checkLabels[$check['key']][1] }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $check['weight'] }}</td>
                                    <td>
                                        @if($check['passed'] === true)
                                            <span class="badge badge-success">کامل</span>
                                        @elseif($check['passed'] === false)
                                            <span class="badge badge-warning">بررسی شود</span>
                                        @else
                                            <span class="badge badge-secondary">ناموجود</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($report->body->analyzed)
                    <div class="row text-center">
                        <div class="col-4"><strong>{{ $report->body->words }}</strong><small class="d-block text-muted">واژه تقریبی</small></div>
                        <div class="col-4"><strong>{{ $report->body->subheadings }}</strong><small class="d-block text-muted">زیرعنوان</small></div>
                        <div class="col-4"><strong>{{ count($report->body->internalPaths) }}</strong><small class="d-block text-muted">مقصد داخلی متمایز</small></div>
                    </div>
                    @if($report->body->imagesWithoutAlt > 0)
                        <p class="alert alert-warning mt-3 mb-0">{{ $report->body->imagesWithoutAlt }} تصویر در متن alt خالی دارد. تصاویر تزئینی ممکن است عمداً alt خالی داشته باشند؛ فقط تصاویر معنادار را بررسی کنید.</p>
                    @endif
                    <small class="text-muted d-block mt-2">لینک‌های داخل متن بررسی می‌شوند؛ لینک‌های منو و سکشن‌های مرتبط یا صحت HTTP مقصد در این شمارش لحاظ نشده‌اند.</small>
                @endif
            </div>
        </div>
        <div class="col-lg-5">
            <div class="pd-20 card-box mb-30">
                <h5 class="h5 mb-3">آمادگی انتشار و سئو</h5>
                <dl>
                    <dt>ترجمه</dt>
                    <dd>{{ $report->translationStatus === 'ready' ? 'آماده' : ($report->translationStatus === 'missing' ? 'مفقود' : 'نیازمند تأیید') }}</dd>
                    <dt>آخرین تغییر محتوا (میلادی)</dt>
                    <dd dir="ltr">{{ $report->lastModified ? substr($report->lastModified, 0, 10) : '—' }}</dd>
                    <dt>بازبینی دوره‌ای</dt>
                    <dd>
                        @if($report->reviewDue)
                            <span class="badge badge-warning">موعد بازبینی رسیده</span>
                        @else
                            {{ $report->seo?->public ? 'هنوز به موعد بازبینی نرسیده' : 'برای محتوای منتشرنشده اعمال نمی‌شود' }}
                        @endif
                        <small class="d-block text-muted">فاصله {{ $reviewAfterDays }} روز؛ نیاز به بررسی انسانی، نه تشخیص قدیمی بودن واقعی محتوا.</small>
                    </dd>
                    <dt>URL فعال</dt>
                    <dd class="text-break" dir="ltr">{{ $report->seo?->selfUrl ?? '—' }}</dd>
                    <dt>Canonical مؤثر</dt>
                    <dd class="text-break" dir="ltr">{{ $report->seo?->canonicalUrl ?? '—' }}</dd>
                    <dt>Robots مؤثر</dt>
                    <dd dir="ltr">{{ $report->seo?->robots ?? '—' }}</dd>
                    <dt>واجد شرایط Sitemap</dt>
                    <dd>
                        @if($report->seo?->shouldIncludeInSitemap())
                            بله
                        @elseif(!$report->seo)
                            خیر — ترجمه در دسترس نیست
                        @elseif(!$report->seo->public)
                            خیر — نسخه هنوز عمومی نیست
                        @elseif(!$report->seo->selfUrl)
                            خیر — اسلاگ فعال معتبر ندارد
                        @elseif(!$report->seo->shouldIndex())
                            خیر — تنظیمات Robots مانع ایندکس هستند
                        @else
                            خیر — Canonical به مقصد دیگری اشاره می‌کند
                        @endif
                    </dd>
                </dl>
                @php
                    $gscRoute = (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.search-console';
                @endphp
                @if($report->seo?->public && $report->seo?->selfUrl
                    && (bool) config('seo-monitor.search_console.enabled', false)
                    && Route::has($gscRoute)
                    && class_exists(\Studiobarg\SeoMonitor\Infrastructure\Persistence\Models\EloquentAlert::class)
                    && Gate::allows('viewAny', \Studiobarg\SeoMonitor\Infrastructure\Persistence\Models\EloquentAlert::class))
                    <a class="btn btn-sm btn-outline-primary mb-2" href="{{ route($gscRoute, ['page' => $report->seo->selfUrl]) }}">عملکرد مقاله در گوگل</a>
                    @if((bool) config('seo-monitor.search_console.inspection.enabled', false)
                        && Route::has((string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.url-inspection'))
                        <a class="btn btn-sm btn-outline-primary mb-2" href="{{ route((string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.url-inspection', ['url' => $report->seo->selfUrl]) }}">وضعیت ایندکس مقاله</a>
                    @endif
                @endif
                @php($actionRoute = (string) config('seo-monitor.route_name_prefix', 'admin.') . 'seo-monitor.actions')
                @if($report->seo?->public && $report->seo?->selfUrl
                    && (bool) config('seo-monitor.actions.enabled', true)
                    && Route::has($actionRoute)
                    && class_exists(\Studiobarg\SeoMonitor\Infrastructure\Persistence\Models\EloquentAlert::class)
                    && Gate::allows('viewAny', \Studiobarg\SeoMonitor\Infrastructure\Persistence\Models\EloquentAlert::class))
                    <a class="btn btn-sm btn-outline-primary mb-2" href="{{ route($actionRoute, ['url' => $report->seo->selfUrl]) }}">اقدامات پیشنهادی سئو</a>
                @endif
                @if($report->seo?->public && $report->seo?->selfUrl)
                    <a target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary" href="{{ $report->seo->selfUrl }}">مشاهده نسخه عمومی</a>
                @endif
            </div>
            <div class="pd-20 card-box mb-30">
                <h5 class="h5 mb-3">پیش‌نمایش اسنیپت جستجو</h5>
                @if($preview)
                    <div class="border rounded p-3" dir="{{ $locale === 'fa' ? 'rtl' : 'ltr' }}">
                        @if($preview->canonicalUrl)
                            <small class="text-muted text-break d-block" dir="ltr">{{ $preview->canonicalUrl }}</small>
                        @endif
                        <p class="h5 text-primary mt-2 mb-2 text-break">{{ $preview->title }}</p>
                        <p class="mb-0 text-break">{{ $preview->description }}</p>
                    </div>
                    <small class="text-muted d-block mt-2">پیش‌نمایش متادیتای فعلی پروژه؛ نمایش واقعی موتور جستجو ممکن است متفاوت باشد.</small>
                @else
                    <p class="text-muted mb-0">ابتدا ترجمه این زبان را ایجاد کنید.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="pd-20 card-box mb-30">
        <h5 class="h5 mb-3">پیشنهاد لینک‌سازی داخلی</h5>
        <p class="text-muted">مقالات مرتبط با برچسب، دسته‌بندی یا خدمت مشترک اولویت دارند؛ خدمات و نمونه‌کارها از روابط موجود پروژه خوانده می‌شوند. مقصدهای موجود در متن تکرار نمی‌شوند. هیچ پیشنهادی خودکار به مقاله اضافه نمی‌شود.</p>
        @if(!$relatedAvailable)
            <div class="alert alert-warning">روابط خدمات و نمونه‌کارهای فاز قبلی در دسترس نیستند؛ پس از اجرای Migration همان فاز می‌توانید آن‌ها را نیز ببینید.</div>
        @endif
        @if($suggestionsUnavailable)
            <div class="alert alert-warning mb-0">پیشنهادها فعلاً قابل محاسبه نیستند. گزارش کیفیت همچنان قابل مشاهده است.</div>
        @elseif($suggestions === [])
            <p class="mb-0 text-muted">پیشنهاد مرتبط جدیدی در محدوده بررسی وجود ندارد. ابتدا ترجمه، برچسب‌ها یا روابط محتوایی را کامل کنید.</p>
        @else
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead><tr><th>مقصد و متن پیشنهادی لینک</th><th>دلیل پیشنهاد</th><th>آدرس لینک</th></tr></thead>
                    <tbody>
                        @foreach($suggestions as $suggestion)
                            <tr>
                                <td>
                                    <span class="badge badge-secondary">{{ $kindLabels[$suggestion['kind']] }}</span>
                                    <a class="d-block mt-1 text-break" target="_blank" rel="noopener" href="{{ $suggestion['url'] }}">{{ $suggestion['title'] }}</a>
                                </td>
                                <td>
                                    @foreach($suggestion['reasons'] as $reason)
                                        <span class="badge badge-light">{{ $reasonLabels[$reason] }}</span>
                                    @endforeach
                                    @if($suggestion['phraseMatch'])
                                        <small class="d-block text-success mt-1">عبارت عنوان در متن دیده شد</small>
                                    @endif
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm" dir="ltr" readonly
                                           aria-label="آدرس لینک {{ $suggestion['title'] }}" value="{{ $suggestion['url'] }}">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <small class="text-muted">آدرس را کپی کرده و پس از بررسی ارتباط واقعی، به‌صورت دستی در ویرایشگر وارد کنید.</small>
        @endif
    </div>
    <div class="pd-20 card-box mb-30">
        <h5 class="mb-3">بررسی مقصد لینک‌های داخلی ذخیره‌شده</h5>
        <p class="text-muted small">حداکثر ۲۰ مقصد یکتا، فقط مسیرهای جزئیات مقاله با نامک و وضعیت انتشار در دیتابیس مقایسه می‌شوند. نشانی‌های دیگر یا نامک‌های قدیمی ممکن است به بررسی دستی نیاز داشته باشند؛ هیچ درخواست HTTP ارسال نمی‌شود.</p>
        @if($linkAuditUnavailable)
            <p class="text-muted">بررسی مقصدها در حال حاضر در دسترس نیست.</p>
        @elseif($linkAudit === [])
            <p class="text-muted">لینک داخلی در متن ذخیره‌شده پیدا نشد.</p>
        @else
            @php
                $linkStates = [
                    'public' => ['text-success', 'مقاله عمومی قابل تشخیص'],
                    'not_public' => ['text-danger', 'مقاله هنوز عمومی نیست'],
                    'unresolved' => ['text-warning', 'نامک حل نشد؛ بررسی دستی'],
                    'unchecked' => ['text-muted', 'خارج از محدوده بررسی مقاله'],
                ];
            @endphp
            <ul class="list-unstyled mb-0">
                @foreach($linkAudit as $destination)
                    <li class="border-bottom py-2">
                        <span class="d-block text-break" dir="ltr">{{ $destination['path'] }}</span>
                        <small class="{{ $linkStates[$destination['state']][0] }}">{{ $linkStates[$destination['state']][1] }}</small>
                    </li>
                @endforeach
            </ul>
            @if(count($report->body->internalPaths) > count($linkAudit))
                <small class="text-muted d-block mt-2">بقیه مقصدها در این گزارش محدود بررسی نشده‌اند.</small>
            @endif
        @endif
    </div>
@endsection
