@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php
    $fa = $member->exists ? $member->translations->firstWhere('locale', 'fa') : null;
    $en = $member->exists ? $member->translations->firstWhere('locale', 'en') : null;
    $social = is_array($member->social_links ?? null) ? $member->social_links : [];

    $oldSkills = old('skills');
    $skillRows = is_array($oldSkills)
        ? array_values($oldSkills)
        : ($member->exists
            ? $member->skills->sortBy('sort_order')->values()->map(static fn ($s): array => [
                'title_fa'   => $s->title_fa,
                'title_en'   => $s->title_en,
                'percentage' => $s->percentage,
                'sort_order' => $s->sort_order,
            ])->all()
            : []);

    $oldExperiences = old('experiences');
    $experienceRows = is_array($oldExperiences)
        ? array_values($oldExperiences)
        : ($member->exists
            ? $member->experiences->sortBy('sort_order')->values()->map(static fn ($e): array => [
                'company_fa'   => $e->company_fa,
                'company_en'   => $e->company_en,
                'role_fa'      => $e->role_fa,
                'role_en'      => $e->role_en,
                'period_label' => $e->period_label,
                'sort_order'   => $e->sort_order,
            ])->all()
            : []);
@endphp

<div class="row">
    <div class="col-md-4 form-group">
        <label>دپارتمان (کد)</label>
        <input type="text" name="department" class="form-control" value="{{ old('department', $member->department) }}">
    </div>
    <div class="col-md-2 form-group">
        <label>سابقه (سال)</label>
        <input type="number" name="experience_years" min="0" max="80" class="form-control" value="{{ old('experience_years', $member->experience_years ?? 0) }}">
    </div>
    <div class="col-md-3 form-group">
        <label>ایمیل</label>
        <input type="email" name="email" class="form-control" value="{{ old('email', $member->email) }}">
    </div>
    <div class="col-md-3 form-group">
        <label>تلفن</label>
        <input type="text" name="phone" class="form-control" value="{{ old('phone', $member->phone) }}">
    </div>
</div>

<div class="row">
    <div class="col-md-4 form-group">
        <label>شناسه نویسنده (User ID اختیاری)</label>
        <input type="text" name="user_id" class="form-control" value="{{ old('user_id', $member->user_id) }}">
    </div>
    <div class="col-md-2 form-group">
        <label>ترتیب نمایش</label>
        <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $member->sort_order ?? 0) }}">
    </div>
    <div class="col-md-3 form-group pt-4">
        <label><input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $member->is_featured) ? 'checked' : '' }}> نمایش در صفحه اصلی (ویژه)</label>
    </div>
    <div class="col-md-3 form-group pt-4">
        <label><input type="checkbox" name="is_active" value="1" {{ old('is_active', $member->is_active ?? true) ? 'checked' : '' }}> فعال</label>
    </div>
</div>

<hr>
<h5>اطلاعات فارسی (FA)</h5>
<div class="row">
    <div class="col-md-4 form-group">
        <label>نام (FA)</label>
        <input type="text" name="translations[fa][name]" class="form-control" value="{{ old('translations.fa.name', $fa?->name) }}">
    </div>
    <div class="col-md-4 form-group">
        <label>سمت (FA)</label>
        <input type="text" name="translations[fa][position]" class="form-control" value="{{ old('translations.fa.position', $fa?->position) }}">
    </div>
    <div class="col-md-4 form-group">
        <label>عنوان دپارتمان (FA)</label>
        <input type="text" name="translations[fa][department_label]" class="form-control" value="{{ old('translations.fa.department_label', $fa?->department_label) }}">
    </div>
    <div class="col-md-6 form-group">
        <label>عنوان بیوگرافی (FA)</label>
        <input type="text" name="translations[fa][bio_title]" class="form-control" value="{{ old('translations.fa.bio_title', $fa?->bio_title) }}">
    </div>
    <div class="col-md-6 form-group">
        <label>عنوان بخش مهارت‌ها (FA)</label>
        <input type="text" name="translations[fa][skills_heading]" class="form-control" value="{{ old('translations.fa.skills_heading', $fa?->skills_heading) }}">
    </div>
    <div class="col-md-12 form-group">
        <label>بیوگرافی کوتاه (FA)</label>
        <textarea name="translations[fa][short_bio]" class="form-control" rows="2">{{ old('translations.fa.short_bio', $fa?->short_bio) }}</textarea>
    </div>
    <div class="col-md-12 form-group">
        <label>بیوگرافی کامل (FA)</label>
        <textarea name="translations[fa][biography]" class="form-control" rows="4">{{ old('translations.fa.biography', $fa?->biography) }}</textarea>
    </div>
    <div class="col-md-12 form-group">
        <label>خلاصه مهارت‌ها (FA)</label>
        <textarea name="translations[fa][skills_summary]" class="form-control" rows="2">{{ old('translations.fa.skills_summary', $fa?->skills_summary) }}</textarea>
    </div>
</div>

<hr>
<h5>English Information (EN)</h5>
<div class="row">
    <div class="col-md-4 form-group">
        <label>Name (EN)</label>
        <input type="text" name="translations[en][name]" class="form-control" value="{{ old('translations.en.name', $en?->name) }}">
    </div>
    <div class="col-md-4 form-group">
        <label>Position (EN)</label>
        <input type="text" name="translations[en][position]" class="form-control" value="{{ old('translations.en.position', $en?->position) }}">
    </div>
    <div class="col-md-4 form-group">
        <label>Department Label (EN)</label>
        <input type="text" name="translations[en][department_label]" class="form-control" value="{{ old('translations.en.department_label', $en?->department_label) }}">
    </div>
    <div class="col-md-6 form-group">
        <label>Biography Title (EN)</label>
        <input type="text" name="translations[en][bio_title]" class="form-control" value="{{ old('translations.en.bio_title', $en?->bio_title) }}">
    </div>
    <div class="col-md-6 form-group">
        <label>Skills Heading (EN)</label>
        <input type="text" name="translations[en][skills_heading]" class="form-control" value="{{ old('translations.en.skills_heading', $en?->skills_heading) }}">
    </div>
    <div class="col-md-12 form-group">
        <label>Short Bio (EN)</label>
        <textarea name="translations[en][short_bio]" class="form-control" rows="2">{{ old('translations.en.short_bio', $en?->short_bio) }}</textarea>
    </div>
    <div class="col-md-12 form-group">
        <label>Biography (EN)</label>
        <textarea name="translations[en][biography]" class="form-control" rows="4">{{ old('translations.en.biography', $en?->biography) }}</textarea>
    </div>
    <div class="col-md-12 form-group">
        <label>Skills Summary (EN)</label>
        <textarea name="translations[en][skills_summary]" class="form-control" rows="2">{{ old('translations.en.skills_summary', $en?->skills_summary) }}</textarea>
    </div>
</div>

<hr>
<div class="d-flex justify-content-between align-items-center mb-2">
    <h5 class="mb-0">مهارت‌ها (Skills)</h5>
    <button type="button" class="btn btn-sm btn-outline-primary" id="add-skill-row">
        <i class="fa fa-plus"></i> افزودن مهارت
    </button>
</div>
<div id="skills-repeater" data-next-index="{{ count($skillRows) }}">
    @foreach($skillRows as $i => $skillRow)
        <div class="row align-items-end border rounded p-2 mb-2 repeater-row" data-repeater-row>
            <div class="col-md-4 form-group mb-1">
                <label>عنوان (FA)</label>
                <input type="text" name="skills[{{ $i }}][title_fa]" class="form-control" value="{{ $skillRow['title_fa'] ?? '' }}" placeholder="مثال: معماری لاراول">
            </div>
            <div class="col-md-4 form-group mb-1">
                <label>Title (EN)</label>
                <input type="text" name="skills[{{ $i }}][title_en]" class="form-control" value="{{ $skillRow['title_en'] ?? '' }}" placeholder="e.g. Laravel Architecture">
            </div>
            <div class="col-md-2 form-group mb-1">
                <label>درصد (0-100)</label>
                <input type="number" name="skills[{{ $i }}][percentage]" class="form-control" min="0" max="100" value="{{ $skillRow['percentage'] ?? 0 }}" required>
            </div>
            <div class="col-md-1 form-group mb-1">
                <label>ترتیب</label>
                <input type="number" name="skills[{{ $i }}][sort_order]" class="form-control" min="0" max="999" value="{{ $skillRow['sort_order'] ?? $i }}">
            </div>
            <div class="col-md-1 form-group mb-1 text-right">
                <button type="button" class="btn btn-sm btn-danger" data-remove-row title="حذف">&times;</button>
            </div>
        </div>
    @endforeach
</div>

<hr>
<div class="d-flex justify-content-between align-items-center mb-2">
    <h5 class="mb-0">سوابق کاری (Experiences)</h5>
    <button type="button" class="btn btn-sm btn-outline-primary" id="add-experience-row">
        <i class="fa fa-plus"></i> افزودن سابقه کاری
    </button>
</div>
<div id="experiences-repeater" data-next-index="{{ count($experienceRows) }}">
    @foreach($experienceRows as $i => $expRow)
        <div class="row align-items-end border rounded p-2 mb-2 repeater-row" data-repeater-row>
            <div class="col-md-2 form-group mb-1">
                <label>شرکت (FA)</label>
                <input type="text" name="experiences[{{ $i }}][company_fa]" class="form-control" value="{{ $expRow['company_fa'] ?? '' }}">
            </div>
            <div class="col-md-2 form-group mb-1">
                <label>Company (EN)</label>
                <input type="text" name="experiences[{{ $i }}][company_en]" class="form-control" value="{{ $expRow['company_en'] ?? '' }}">
            </div>
            <div class="col-md-2 form-group mb-1">
                <label>نقش (FA)</label>
                <input type="text" name="experiences[{{ $i }}][role_fa]" class="form-control" value="{{ $expRow['role_fa'] ?? '' }}">
            </div>
            <div class="col-md-2 form-group mb-1">
                <label>Role (EN)</label>
                <input type="text" name="experiences[{{ $i }}][role_en]" class="form-control" value="{{ $expRow['role_en'] ?? '' }}">
            </div>
            <div class="col-md-2 form-group mb-1">
                <label>بازه زمانی</label>
                <input type="text" name="experiences[{{ $i }}][period_label]" class="form-control" value="{{ $expRow['period_label'] ?? '' }}" placeholder="2020 - Present">
            </div>
            <div class="col-md-1 form-group mb-1">
                <label>ترتیب</label>
                <input type="number" name="experiences[{{ $i }}][sort_order]" class="form-control" min="0" max="999" value="{{ $expRow['sort_order'] ?? $i }}">
            </div>
            <div class="col-md-1 form-group mb-1 text-right">
                <button type="button" class="btn btn-sm btn-danger" data-remove-row title="حذف">&times;</button>
            </div>
        </div>
    @endforeach
</div>

<hr>
<h5>شبکه‌های اجتماعی و تصاویر</h5>
<div class="row">
    @foreach(['linkedin', 'github', 'twitter', 'instagram', 'website'] as $network)
        <div class="col-md-4 form-group">
            <label>{{ ucfirst($network) }}</label>
            <input type="url" name="social_links[{{ $network }}]" class="form-control" value="{{ old('social_links.' . $network, $social[$network] ?? '') }}">
        </div>
    @endforeach
    <div class="col-md-6 form-group">
        <label>تصویر کارت</label>
        <input type="file" name="card_image" class="form-control" accept="image/jpeg,image/png,image/webp">
    </div>
    <div class="col-md-6 form-group">
        <label>تصویر پروفایل</label>
        <input type="file" name="portrait_image" class="form-control" accept="image/jpeg,image/png,image/webp">
    </div>
</div>

<div class="mt-4">
    <button type="submit" class="btn btn-primary">ذخیره</button>
    <a href="{{ route('admin.team.index') }}" class="btn btn-secondary">انصراف</a>
</div>

<template id="skill-row-template">
    <div class="row align-items-end border rounded p-2 mb-2 repeater-row" data-repeater-row>
        <div class="col-md-4 form-group mb-1">
            <label>عنوان (FA)</label>
            <input type="text" name="skills[__INDEX__][title_fa]" class="form-control" placeholder="مثال: معماری لاراول">
        </div>
        <div class="col-md-4 form-group mb-1">
            <label>Title (EN)</label>
            <input type="text" name="skills[__INDEX__][title_en]" class="form-control" placeholder="e.g. Laravel Architecture">
        </div>
        <div class="col-md-2 form-group mb-1">
            <label>درصد (0-100)</label>
            <input type="number" name="skills[__INDEX__][percentage]" class="form-control" min="0" max="100" value="80" required>
        </div>
        <div class="col-md-1 form-group mb-1">
            <label>ترتیب</label>
            <input type="number" name="skills[__INDEX__][sort_order]" class="form-control" min="0" max="999" value="__INDEX__">
        </div>
        <div class="col-md-1 form-group mb-1 text-right">
            <button type="button" class="btn btn-sm btn-danger" data-remove-row title="حذف">&times;</button>
        </div>
    </div>
</template>

<template id="experience-row-template">
    <div class="row align-items-end border rounded p-2 mb-2 repeater-row" data-repeater-row>
        <div class="col-md-2 form-group mb-1">
            <label>شرکت (FA)</label>
            <input type="text" name="experiences[__INDEX__][company_fa]" class="form-control">
        </div>
        <div class="col-md-2 form-group mb-1">
            <label>Company (EN)</label>
            <input type="text" name="experiences[__INDEX__][company_en]" class="form-control">
        </div>
        <div class="col-md-2 form-group mb-1">
            <label>نقش (FA)</label>
            <input type="text" name="experiences[__INDEX__][role_fa]" class="form-control">
        </div>
        <div class="col-md-2 form-group mb-1">
            <label>Role (EN)</label>
            <input type="text" name="experiences[__INDEX__][role_en]" class="form-control">
        </div>
        <div class="col-md-2 form-group mb-1">
            <label>بازه زمانی</label>
            <input type="text" name="experiences[__INDEX__][period_label]" class="form-control" placeholder="2020 - Present">
        </div>
        <div class="col-md-1 form-group mb-1">
            <label>ترتیب</label>
            <input type="number" name="experiences[__INDEX__][sort_order]" class="form-control" min="0" max="999" value="__INDEX__">
        </div>
        <div class="col-md-1 form-group mb-1 text-right">
            <button type="button" class="btn btn-sm btn-danger" data-remove-row title="حذف">&times;</button>
        </div>
    </div>
</template>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function setupRepeater(containerId, addBtnId, templateId) {
        var container = document.getElementById(containerId);
        var addBtn = document.getElementById(addBtnId);
        var tpl = document.getElementById(templateId);
        if (!container || !addBtn || !tpl) return;

        addBtn.addEventListener('click', function () {
            var idx = parseInt(container.getAttribute('data-next-index') || '0', 10);
            var html = tpl.innerHTML.replace(/__INDEX__/g, String(idx));
            var wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            if (wrapper.firstElementChild) {
                container.appendChild(wrapper.firstElementChild);
            }
            container.setAttribute('data-next-index', String(idx + 1));
        });

        container.addEventListener('click', function (e) {
            var target = e.target.closest('[data-remove-row]');
            if (!target) return;
            var row = target.closest('[data-repeater-row]');
            if (row) row.remove();
        });
    }

    setupRepeater('skills-repeater', 'add-skill-row', 'skill-row-template');
    setupRepeater('experiences-repeater', 'add-experience-row', 'experience-row-template');
});
</script>
@endpush
