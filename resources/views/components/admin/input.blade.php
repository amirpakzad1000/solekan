@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'readonly' => false])
<div class="fv-row mb-4">
    <label class="form-label fw-semibold" for="{{ $name }}">{{ $label }} @if($required)<span class="text-danger">*</span>@endif</label>
    @if($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" {{ $attributes->class(['form-control', 'form-control-solid', 'is-invalid' => $errors->has($name)]) }} @required($required) @readonly($readonly)>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" {{ $attributes->class(['form-control', 'form-control-solid', 'is-invalid' => $errors->has($name)]) }} @if(!in_array($type, ['password', 'file'], true)) value="{{ $readonly ? $value : old($name, $value) }}" @endif @required($required) @readonly($readonly)>
    @endif
    @if($hint)<small class="form-text text-muted">{{ $hint }}</small>@endif
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
