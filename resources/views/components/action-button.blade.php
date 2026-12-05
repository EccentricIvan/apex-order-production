@props(['href' => null, 'variant' => 'primary', 'type' => 'button'])
@php($classes = 'button'.($variant === 'secondary' ? ' secondary' : '').($variant === 'subtle' ? ' subtle' : ''))
@if($href)
    <a href="{{ $href }}" {{ $attributes->class([$classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class([$classes]) }}>{{ $slot }}</button>
@endif
