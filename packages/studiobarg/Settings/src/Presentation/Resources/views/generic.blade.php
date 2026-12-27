@extends(config('settings.admin_layout') ?: 'settings::layouts.portable')

@section('title', __('settings::messages.title'))

@section('content')
<h1>{{ __('settings::messages.title') }}</h1>
@if(session('success'))
    <p role="status">{{ session('success') }}</p>
@endif
@if($errors->any())
    <div role="alert">
        <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
@php
    $routePrefix = config('settings.route_name_prefix', 'settings.');
    $groups = (array) config('settings.groups', []);
    $locales = (array) config('settings.locales', [app()->getLocale()]);
    $groupSettings = $settingsByGroup->get($activeTab, collect());
@endphp
<nav aria-label="{{ __('settings::messages.title') }}">
    @foreach($groups as $group => $label)
        <a href="{{ route($routePrefix . 'index', ['tab' => $group]) }}" @if($activeTab === $group) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
@if(array_key_exists($activeTab, $groups))
    <h2>{{ $groups[$activeTab] }}</h2>
    <form method="POST" action="{{ route($routePrefix . 'group.update', $activeTab) }}" enctype="multipart/form-data">
        @csrf
        @forelse($groupSettings as $setting)
            @php
                $key = $setting->key;
                $type = $setting->getTypeEnum()->value;
                $label = data_get(config('settings.field_meta', [])[$key] ?? [], 'label', $key);
                $locked = in_array($key, $rawHtmlKeys, true) && !$canManageRawHtml;
                $fieldLocales = $setting->is_translatable && $type !== 'image' ? $locales : [null];
            @endphp
            <fieldset @disabled($locked)>
                <legend>{{ $label }}</legend>
                @if($locked)
                    <p>{{ __('settings::messages.super_admin_only') }}</p>
                @endif
                @if($type === 'image')
                    @if(!empty($mediaUrls[$key]))
                        <img src="{{ $mediaUrls[$key] }}" alt="{{ $label }}" width="120">
                    @endif
                    <label for="setting-{{ $loop->index }}">{{ $label }}</label>
                    <input id="setting-{{ $loop->index }}" type="file" name="files[{{ $key }}]" accept=".jpg,.jpeg,.png,.webp,.gif,.ico">
                @else
                    @foreach($fieldLocales as $locale)
                        @php
                            $name = 'settings[' . $key . ']' . ($locale !== null ? '[' . $locale . ']' : '');
                            $value = $locale !== null
                                ? ($setting->payload[$locale] ?? null)
                                : $setting->getValue();
                            $submitted = old('settings', []);
                            if (is_array($submitted) && array_key_exists($key, $submitted)) {
                                $value = $locale !== null ? ($submitted[$key][$locale] ?? $value) : $submitted[$key];
                            }
                        @endphp
                        <label>
                            <span>{{ $locale !== null ? strtoupper($locale) : $label }}</span>
                            @if($type === 'boolean')
                                <select name="{{ $name }}">
                                    <option value="1" @selected(filter_var($value, FILTER_VALIDATE_BOOLEAN))>{{ __('settings::messages.yes') }}</option>
                                    <option value="0" @selected(!filter_var($value, FILTER_VALIDATE_BOOLEAN))>{{ __('settings::messages.no') }}</option>
                                </select>
                            @elseif(in_array($type, ['textarea', 'rich_text', 'json'], true))
                                <textarea name="{{ $name }}" rows="4">{{ $type === 'json' && !is_string($value) ? json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : $value }}</textarea>
                            @else
                                <input name="{{ $name }}" value="{{ $value }}">
                            @endif
                        </label>
                    @endforeach
                @endif
                @if($help = config('settings.field_meta', [])[$key]['help'] ?? null)
                    <small>{{ $help }}</small>
                @endif
            </fieldset>
        @empty
            <p>{{ __('settings::messages.no_settings') }}</p>
        @endforelse
        @if($groupSettings->isNotEmpty())
            <button type="submit">{{ __('settings::messages.save') }}</button>
        @endif
    </form>
@endif
@endsection
