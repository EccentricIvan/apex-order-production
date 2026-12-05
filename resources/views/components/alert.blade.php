@props(['type' => 'success'])
@php($class = $type === 'error' ? 'alert' : 'notice')
<div {{ $attributes->class([$class]) }} role="{{ $type === 'error' ? 'alert' : 'status' }}">
    {{ $slot }}
</div>
