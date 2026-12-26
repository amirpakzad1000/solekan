@props(['value' => null])
<label {{ $attributes }}>{{ $value ?? $slot }}</label>
