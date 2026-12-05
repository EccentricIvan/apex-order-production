@props(['title', 'value', 'description' => null])
<section {{ $attributes->class(['panel', 'metric-card']) }}>
    <h2>{{ $title }}</h2>
    <p class="metric-value">{{ $value }}</p>
    @if($description)<small>{{ $description }}</small>@endif
</section>
