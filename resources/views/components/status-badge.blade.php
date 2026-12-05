@props(['status'])
@php
    $tone = match (strtolower((string) $status)) {
        'delivered', 'paid', 'approved', 'active' => 'status-positive',
        'cancelled', 'overdue', 'disabled', 'rejected' => 'status-negative',
        'in production', 'design review', 'pending', 'partially paid' => 'status-progress',
        default => 'status-neutral',
    };
@endphp
<span {{ $attributes->class(['pill', $tone]) }}>{{ $status }}</span>
