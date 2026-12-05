@props(['image', 'caption' => null])
<figure {{ $attributes->class(['page-photo']) }}>
    <img src="{{ asset('images/'.$image) }}" alt="" aria-hidden="true">
    @if($caption)<figcaption>{{ $caption }}</figcaption>@endif
</figure>
