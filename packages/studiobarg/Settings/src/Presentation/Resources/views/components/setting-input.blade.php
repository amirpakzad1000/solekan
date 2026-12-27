@props(['name', 'label', 'type' => 'text', 'value' => '', 'required' => false, 'help' => null, 'icon' => null])

<div class="form-group settings-form-group">
    <label for="{{ $name }}" class="form-label">
        @if($icon)
            <i class="icon-copy dw {{ $icon }}"></i>
        @endif
        {{ $label }}
        @if($required)
            <span class="text-danger">*</span>
        @endif
    </label>
    
    <div class="input-wrapper">
        @if($type === 'textarea')
            <textarea 
                name="{{ $name }}" 
                id="{{ $name }}" 
                class="form-control settings-input @error($name) is-invalid @enderror"
                @if($required) required @endif
                rows="4"
                placeholder="{{ $help ?: $label }}"
            >{{ old($name, $value) }}</textarea>
        @elseif($type === 'boolean')
            <select 
                name="{{ $name }}" 
                id="{{ $name }}" 
                class="form-control settings-input settings-select @error($name) is-invalid @enderror"
                @if($required) required @endif
            >
                <option value="0" {{ old($name, $value) == '0' || old($name, $value) == false ? 'selected' : '' }}>خیر</option>
                <option value="1" {{ old($name, $value) == '1' || old($name, $value) == true ? 'selected' : '' }}>بله</option>
            </select>
        @else
            <input 
                type="{{ $type }}" 
                name="{{ $name }}" 
                id="{{ $name }}" 
                class="form-control settings-input @error($name) is-invalid @enderror"
                value="{{ old($name, $value) }}"
                placeholder="{{ $help ?: $label }}"
                @if($required) required @endif
                @if($type === 'number') step="0.01" @endif
            >
        @endif
        
        @error($name)
            <div class="invalid-feedback">
                <i class="icon-copy dw dw-warning"></i>
                {{ $message }}
            </div>
        @enderror
    </div>
    
    @if($help && $type !== 'textarea')
        <small class="form-text text-muted">
            <i class="icon-copy dw dw-info"></i>
            {{ $help }}
        </small>
    @endif
</div>

