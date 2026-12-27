@php
    $statPresentation = \Studiobarg\Service\Presentation\Support\ServiceSectionPresentation::class;
@endphp
<div class="statistic-item border rounded p-3 mb-2 bg-light" data-stat-index="{{ $statIndex }}">
    <div class="d-flex justify-content-end mb-2">
        <button type="button" class="btn btn-sm btn-outline-danger js-remove-statistic">حذف شاخص</button>
    </div>
    <div class="form-group">
        <label class="small">منبع شاخص</label>
        <select name="sections[{{ $sectionIndex }}][settings][statistics][{{ $statIndex }}][source]" class="form-control form-control-sm">
            @foreach($statPresentation::STATISTIC_SOURCES as $source => $sourceLabel)
                <option value="{{ $source }}" @selected(($statPresentation::statisticSource($statistic) ?? 'manual') === $source)>{{ $sourceLabel }}</option>
            @endforeach
        </select>
        <small class="text-muted">در حالت خودکار مقدار دستی نادیده گرفته می‌شود. عنوان هر زبان را متناسب با شمارش واقعی انتخاب کنید.</small>
    </div>
    @foreach(['fa' => 'فارسی', 'en' => 'English'] as $lang => $label)
        <div class="border rounded p-2 mb-2" dir="{{ $lang === 'fa' ? 'rtl' : 'ltr' }}">
            <strong>{{ $label }}</strong>
            <div class="row">
                <div class="col-md-4 form-group mb-2">
                    <label class="small">{{ $lang === 'fa' ? 'مقدار و واحد' : 'Value and unit' }}</label>
                    <input type="text" maxlength="80" name="sections[{{ $sectionIndex }}][settings][statistics][{{ $statIndex }}][{{ $lang }}][value]" class="form-control form-control-sm"
                           value="{{ $statPresentation::localized($statistic, $lang, 'value') }}">
                </div>
                <div class="col-md-8 form-group mb-2">
                    <label class="small">{{ $lang === 'fa' ? 'عنوان شاخص' : 'Metric label' }}</label>
                    <input type="text" maxlength="120" name="sections[{{ $sectionIndex }}][settings][statistics][{{ $statIndex }}][{{ $lang }}][label]" class="form-control form-control-sm"
                           value="{{ $statPresentation::localized($statistic, $lang, 'label') }}">
                </div>
                <div class="col-12 form-group mb-0">
                    <label class="small">{{ $lang === 'fa' ? 'توضیح، منبع یا بازه زمانی' : 'Description, source or timeframe' }}</label>
                    <input type="text" maxlength="255" name="sections[{{ $sectionIndex }}][settings][statistics][{{ $statIndex }}][{{ $lang }}][description]" class="form-control form-control-sm"
                           value="{{ $statPresentation::localized($statistic, $lang, 'description') }}">
                </div>
            </div>
        </div>
    @endforeach
</div>
