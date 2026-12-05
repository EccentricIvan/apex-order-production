@extends('layout')
@section('title','Billing')
@section('bg','lobby.jpg')
@section('content')
<header class="section-head"><h1>Invoices & receipts</h1>@if(auth()->user()->role==='accountant')<a class="button secondary" href="/orders">Find order to invoice</a>@endif</header>
<x-page-photo image="lobby.jpg" caption="Lounge seating · upholstery and joinery" />
<section class="panel"><form class="filters">
<label>Search billing<input name="q" value="{{ request('q') }}" placeholder="Order, client, or payment reference"></label>
<label>Invoice status<select name="status"><option value="">All statuses</option>@foreach(['paid','unpaid'] as $status)<option value="{{ $status }}" @selected(request('status')===$status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
<label>Payment method<select name="method"><option value="">All methods</option>@foreach(['Bank transfer','Card','Cash','Mobile money'] as $method)<option @selected(request('method')===$method)>{{ $method }}</option>@endforeach</select></label>
<button class="button">Apply filters</button></form></section>
<section class="panel"><h2>Invoices</h2><div class="table-wrap"><table><thead><tr><th>Invoice</th><th>Order</th><th>Client</th><th>Due</th><th>Total</th><th>Balance</th></tr></thead><tbody>
@forelse($invoices as $invoice)<tr><td><a href="/billing/invoice/{{ $invoice->id }}">#{{ $invoice->id }} PDF</a></td><td><a href="/orders/{{ $invoice->order_id }}">{{ $invoice->number }}</a></td><td>{{ $invoice->client }}</td><td>{{ $invoice->due_date }}</td><td>{{ number_format($invoice->total/100,2) }}</td><td>{{ number_format(($invoice->total-$invoice->paid)/100,2) }}</td></tr>
@empty<tr><td colspan="6">No matching invoices.</td></tr>@endforelse
</tbody></table></div>@include('_pagination',['page'=>$invoices,'label'=>'Invoice pages'])</section>
<section class="panel"><h2>Payments</h2><div class="table-wrap"><table><thead><tr><th>Receipt</th><th>Order</th><th>Client</th><th>Date</th><th>Method</th><th>Amount</th></tr></thead><tbody>
@forelse($payments as $payment)<tr><td><a href="/billing/receipt/{{ $payment->id }}">{{ $payment->reference }} PDF</a></td><td>{{ $payment->number }}</td><td>{{ $payment->client }}</td><td>{{ $payment->paid_on }}</td><td>{{ $payment->method }}</td><td>{{ number_format($payment->amount/100,2) }}</td></tr>
@empty<tr><td colspan="6">No matching payments.</td></tr>@endforelse
</tbody></table></div>@include('_pagination',['page'=>$payments,'label'=>'Payment pages'])</section>
@endsection
