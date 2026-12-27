@php
    $sectionState = \Studiobarg\Service\Presentation\Support\ServiceSectionEditorState::class;
    $attemptedSectionEditor = session()->hasOldInput('sections_editor_count');
    $sectionEditorRestoring = $attemptedSectionEditor && $sectionState::complete(old('sections_editor_count'), old('sections_editor_end'), old('sections'));
    $sectionRevision = $service->exists
        ? ($sectionEditorRestoring
            ? $sectionState::text(old('sections_revision'))
            : \Studiobarg\Service\Infrastructure\Support\ServiceSectionRevision::fromLoaded($service))
        : null;
    $sectionEditorRows = $sectionState::rows($service->sections ?? [], $sectionEditorRestoring ? (old('sections') ?? []) : null);
@endphp
<form action="{{ $actionRoute }}"
      method="POST"
      class="js-service-form"
      data-form-uid="{{ $formUid }}"
      enctype="multipart/form-data">
    @csrf
    @if(strtoupper($method) === 'PUT')
        @method('PUT')
    @endif

    @if($service->exists)
        <input type="hidden" name="sections_revision" value="{{ $sectionRevision }}">
        <div class="d-none" data-section-write-url="{{ route('admin.services.sections.store', ['service' => $service->id]) }}"></div>
        @error('sections_revision')
            <div class="alert alert-warning">{{ $message }}
                <a class="alert-link" href="{{ route('admin.services.edit', ['service' => $service->id]) }}">باز کردن نسخه جدید (تغییرات ذخیره‌نشده کنار گذاشته می‌شوند)</a>
            </div>
        @enderror
    @endif
    <input type="hidden" name="sections_editor_count" value="{{ count($sectionEditorRows) }}">
    @include('service::admin.services.partials._tabs')
    {{-- Must remain after all dynamic fields; detect PHP input truncation before syncing. --}}
    <input type="hidden" name="sections_editor_end" value="1">

    <div class="form-group text-center mt-4">

        <button class="btn btn-primary btn-lg" type="submit">
            <i class="fa fa-save"></i>
            ذخیره تغییرات
        </button>

        <a href="{{ route('admin.services.index') }}"
           class="btn btn-outline-secondary btn-lg">
            بازگشت
        </a>

        @if($service->exists)
            <a href="{{ route('admin.services.media.index',$service) }}"
               class="btn btn-info btn-lg">
                مدیریت رسانه
            </a>
        @endif
    </div>

</form>

{{-- Dedicated Headless Media Picker for Service Editor.js blocks & Feature Step rows --}}
<div class="d-none" aria-hidden="true" style="display:none !important;">
    <x-media-selector
        id="editor_media_picker"
        name="editor_media_picker_noop"
        collection="services"
        :multiple="true"
    />
</div>
