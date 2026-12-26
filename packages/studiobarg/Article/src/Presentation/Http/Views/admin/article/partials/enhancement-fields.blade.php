{{-- Optional editorial fields: published_at, scheduled_at, is_featured, priority, internal_note (Commit 3). --}}
@php $article = $article ?? null; @endphp
<div class="form-group">
    <label>تاریخ انتشار (واقعی)</label>
    <input type="datetime-local" name="published_at" class="form-control @error('published_at') is-invalid @enderror"
           value="{{ old('published_at', $article && $article->published_at ? $article->published_at->format('Y-m-d\TH:i') : '') }}"
           placeholder="">
    <small class="form-text text-muted">برای مقالهٔ «منتشر شده» می‌توانید تاریخ و زمان انتشار را تغییر دهید.</small>
    @error('published_at')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
<div class="form-group">
    <label>تاریخ برنامه‌ریزی انتشار</label>
    <input type="datetime-local" name="scheduled_at" class="form-control @error('scheduled_at') is-invalid @enderror"
           value="{{ old('scheduled_at', $article && $article->scheduled_at ? $article->scheduled_at->format('Y-m-d\TH:i') : '') }}">
    <small class="form-text text-muted">زمان برنامه‌ریزی‌شده برای انتشار (اختیاری؛ روی وضعیت فعلی اثر نمی‌گذارد).</small>
    @error('scheduled_at')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="form-group">
    <div class="custom-control custom-checkbox">
        <input type="checkbox" class="custom-control-input" id="is_featured" name="is_featured" value="1"
               {{ old('is_featured', $article?->is_featured ?? false) ? 'checked' : '' }}>
        <label class="custom-control-label" for="is_featured">مقاله ویژه</label>
    </div>
</div>

<div class="form-group">
    <label>اولویت (۰–۲۵۵)</label>
    <input type="number" name="priority" class="form-control @error('priority') is-invalid @enderror" min="0" max="255"
           value="{{ old('priority', $article?->priority ?? 0) }}">
    @error('priority')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="form-group">
    <label>یادداشت داخلی</label>
    <textarea name="internal_note" class="form-control @error('internal_note') is-invalid @enderror" rows="2">{{ old('internal_note', $article?->internal_note ?? '') }}</textarea>
    @error('internal_note')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
