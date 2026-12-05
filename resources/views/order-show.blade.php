@extends('layout')
@section('title',$order->number)
@section('bg','entrance.jpg')
@section('content')
@php
$role = auth()->user()->role;
$stages = \App\Services\Workshop::STAGES;
$position = array_search($order->stage,$stages,true);
$next = $stages[$position+1] ?? null;
@endphp
<header class="section-head"><div><a href="/orders">← Orders</a><span class="eyebrow">{{ $order->number }}</span><h1>{{ $order->title }}</h1></div>
@if(in_array($role,['admin','sales']) && $position < 2)
<div class="row-actions"><a class="button secondary" href="/orders/{{ $order->id }}/edit">Edit order</a>
@if($role === 'admin' || $role === 'sales')
@if($position === 0 && ! $invoice)
<form method="post" action="/orders/{{ $order->id }}" onsubmit="return confirm('Cancel this order? Allocated stock will be returned and this action cannot be undone.')">@csrf @method('DELETE')<button class="button danger" type="submit">Cancel order</button></form>
@endif
@endif
</div>@endif</header>
<x-page-photo image="entrance.jpg" caption="Finished joinery · ready for delivery" />
<section class="panel"><div class="section-head compact"><h2>Order details</h2><x-status-badge :status="$order->stage" /></div>
<dl class="form-grid"><div><dt>Client</dt><dd>{{ $order->client }}</dd></div><div><dt>Category</dt><dd>{{ $order->category }}</dd></div><div><dt>Delivery due</dt><dd>{{ $order->due_date }}</dd></div>
@if($role !== 'client')
<div><dt>Designer</dt><dd>{{ $order->designer }}</dd></div>
@endif
@if(in_array($role,['admin','sales','accountant','client']))<div><dt>Order value</dt><dd>{{ number_format($order->price/100,2) }}</dd></div>@endif
</dl>
@if($role !== 'client' || $position > 0)<h3>Client specifications</h3><p class="preserve">{{ $order->specifications }}</p>
@if($position > 0)<p><a href="/orders/{{ $order->id }}/specifications">Download specifications (PDF)</a></p>@endif
@endif
@if($materials->isNotEmpty())<h3>Materials allocated</h3><ul>@foreach($materials as $line)<li>{{ $line->name }} · {{ $line->quantity }} {{ $line->unit }}</li>@endforeach</ul>@endif
@if($next && ($role === 'admin' || ($position === 0 ? $role === 'designer' : $role === 'craftsman')))
<form method="post" action="/orders/{{ $order->id }}/stage">@csrf<input type="hidden" name="current_stage" value="{{ $order->stage }}"><button class="button">Mark {{ $next }}</button></form>
@endif
</section>
@if($role !== 'client')
<section class="panel"><h2>Production schedule</h2>@include('_schedule')</section>
@endif
<section class="panel"><h2>{{ $role === 'client' ? 'Approved design files' : 'Design revisions' }}</h2>
@forelse($revisions as $revision)
<div class="entry"><a href="/designs/{{ $revision->id }}">{{ $revision->filename }}</a> <small>{{ $revision->created_at }}</small>
@if($revision->approved_at)<span class="pill">Approved</span>@endif
@if($role !== 'client')<p class="preserve">{{ $revision->notes }}</p>@endif</div>
@empty<p>No design files available.</p>@endforelse
@if(in_array($role,['admin','designer']) && $position === 0)
<form method="post" action="/orders/{{ $order->id }}/revisions" enctype="multipart/form-data" class="form-grid">@csrf
<label>Blueprint (PDF, PNG, or JPEG)<input type="file" name="design" accept=".pdf,.png,.jpg,.jpeg" required></label>
<label>Revision notes<textarea name="notes" required>{{ old('notes') }}</textarea></label><div><button class="button">Upload revision</button></div>
</form>@endif
</section>
@if(in_array($role,['admin','accountant','client']))
<section class="panel"><h2>Invoice & payments</h2>
@if($invoice)
<p><a href="/billing/invoice/{{ $invoice->id }}">Download invoice #{{ $invoice->id }}</a></p>
<dl class="form-grid"><div><dt>Total</dt><dd>{{ number_format($invoice->total/100,2) }}</dd></div><div><dt>Paid</dt><dd>{{ number_format($invoice->paid/100,2) }}</dd></div><div><dt>Outstanding balance</dt><dd>{{ number_format(($invoice->total-$invoice->paid)/100,2) }}</dd></div></dl>
@foreach($payments as $payment)<p>{{ $payment->paid_on }} · {{ number_format($payment->amount/100,2) }} · {{ $payment->method }} · <a href="/billing/receipt/{{ $payment->id }}">Receipt {{ $payment->reference }}</a></p>@endforeach
@include('_pagination',['page'=>$payments])
@if($role === 'accountant' && $invoice->paid < $invoice->total)
<form class="form-grid" method="post" action="/invoices/{{ $invoice->id }}/payments">@csrf
<label>Amount<input type="number" name="amount" min=".01" step=".01" value="{{ old('amount') }}" required></label>
<label>Payment reference<input name="reference" value="{{ old('reference') }}" required maxlength="100"></label>
<label>Method<select name="method" required>@foreach(['Bank transfer','Card','Cash','Mobile money'] as $method)<option @selected(old('method')===$method)>{{ $method }}</option>@endforeach</select></label>
<label>Payment date<input type="date" name="paid_on" value="{{ old('paid_on',today()->toDateString()) }}" required></label>
<div><button class="button">Record payment</button></div>
</form>@endif
@elseif($role === 'accountant')
<form class="filters" method="post" action="/orders/{{ $order->id }}/invoice">@csrf<label>Invoice due date<input type="date" name="due_date" value="{{ old('due_date',$order->due_date) }}" required></label><button class="button">Generate invoice</button></form>
@else
<p>No invoice has been issued.</p>
@endif
</section>@endif
@endsection
