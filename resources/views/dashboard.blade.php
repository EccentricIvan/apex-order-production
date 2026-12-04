@extends('layout')
@section('title','Overview')
@section('content')
<header class="section-head"><div><span class="eyebrow">{{ now()->format('l, j F Y') }}</span><h1>Overview</h1></div>
@if(in_array(auth()->user()->role,['admin','sales']))<a class="button" href="/orders/create">New order</a>@endif</header>
<div class="metrics">
<div class="panel"><small>Orders today</small><strong>{{ $today }}</strong></div>
<div class="panel"><small>Open orders</small><strong>{{ $counts->sum()-$counts->get('Delivered',0) }}</strong></div>
<div class="panel"><small>In production</small><strong>{{ $counts->get('In Production',0) }}</strong></div>
@if($unpaid !== null)<div class="panel"><small>Unpaid invoices</small><strong>{{ $unpaid }}</strong></div>@endif
</div>
<div class="dashboard-grid">
<section class="panel"><h2>Production pipeline</h2>
@foreach(\App\Services\Workshop::STAGES as $stage)
@php($value = $counts->get($stage,0))
<div class="bar-row"><span>{{ $stage }}</span><progress max="{{ max(1,$counts->max()) }}" value="{{ $value }}" aria-label="{{ $stage }}"></progress><b>{{ $value }}</b></div>
@endforeach
</section>
@if($trend->isNotEmpty())<section class="panel"><h2>Monthly cash receipts</h2>
@foreach($trend as $point)
<div class="bar-row revenue"><span>{{ $point['month'] }}</span><progress max="{{ max(1,$trend->max('total')) }}" value="{{ $point['total'] }}" aria-label="{{ $point['month'] }}"></progress><b>{{ number_format($point['total']/100,2) }}</b></div>
@endforeach
</section>@endif
</div>
@if($agenda)
<section class="panel"><h2>{{ auth()->user()->role === 'craftsman' ? 'My production assignments' : 'Workshop schedule' }}</h2>
<form class="filters" action="/"><label>Work date<input type="date" name="work_date" value="{{ $workDate }}" required></label><button class="button">Show date</button></form>
<div class="table-wrap"><table><thead><tr><th>Order</th><th>Craftsman</th><th>Planned hours</th><th>Stage</th></tr></thead><tbody>
@forelse($agenda as $assignment)
<tr><td><a href="/orders/{{ $assignment->id }}">{{ $assignment->number }} · {{ $assignment->title }}</a></td><td>{{ $assignment->craftsman }}</td><td>{{ $assignment->planned_hours }}</td><td>{{ $assignment->stage }} @if($workDate > $assignment->due_date)<span class="pill">After delivery deadline</span>@endif</td></tr>
@empty<tr><td colspan="4">No assignments on this date.</td></tr>@endforelse
</tbody></table></div>
@include('_pagination',['page'=>$agenda])
</section>
@endif
@if($workloads->isNotEmpty())<section class="panel"><h2>Workshop capacity on {{ $workDate }}</h2>
<div class="table-wrap"><table><thead><tr><th>Craftsman</th><th>Booked hours</th><th>Available hours</th></tr></thead><tbody>
@foreach($workloads as $person)<tr><td>{{ $person->name }}</td><td>{{ $person->daily_capacity-$person->remaining }}</td><td>{{ $person->remaining }}</td></tr>@endforeach
</tbody></table></div></section>@endif
<section class="panel"><div class="section-head compact"><h2>Recent orders</h2><a href="/orders">View all orders</a></div>@include('_orders',['items'=>$recent])</section>
@endsection