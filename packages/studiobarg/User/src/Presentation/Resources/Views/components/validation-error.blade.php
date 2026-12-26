@props(['field'])
@error($field)<span {{ $attributes->merge(['class'=>'text-danger','role'=>'alert']) }}>{{ $message }}</span>@enderror
