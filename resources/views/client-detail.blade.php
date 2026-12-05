@extends('layout')
@section('bg','crowne.jpg')
@section('title',$client->name)
@section('content')
<header class="section-head"><div><a href="/directory/clients">← Clients</a><span class="eyebrow">Client record</span><h1>{{ $client->name }}</h1></div>
<a class="button secondary" href="/directory/clients">Back to clients</a></header>
<section class="panel"><div class="section-head compact"><h2>Profile</h2><x-status-badge :status="$client->disabled_at ? 'Disabled' : 'Active'" /></div>
<dl class="form-grid">
<div><dt>Company</dt><dd>{{ $client->company ?: '—' }}</dd></div>
<div><dt>Email</dt><dd>{{ $client->email }}</dd></div>
<div><dt>Phone</dt><dd>{{ $client->phone ?: '—' }}</dd></div>
<div><dt>Client since</dt><dd>{{ substr($client->created_at, 0, 10) }}</dd></div>
</dl>
</section>
<section class="panel"><h2>Orders ({{ $orders->count() }})</h2>
<div class="table-wrap"><table><thead><tr><th>Order</th><th>Title</th><th>Category</th><th>Designer</th><th>Stage</th><th>Value</th></tr></thead><tbody>
@forelse($orders as $order)
<tr><td><a class="table-link" href="/orders/{{ $order->id }}">{{ $order->number }}</a></td><td>{{ $order->title }}</td><td>{{ $order->category }}</td><td>{{ $order->designer }}</td><td><x-status-badge :status="$order->stage" /></td><td>{{ number_format($order->price/100,2) }}</td></tr>
@empty<tr><td colspan="6"><div class="empty-state"><img src="{{ asset('images/empty-orders.svg') }}" alt=""><span>No orders for this client yet.</span></div></td></tr>@endforelse
</tbody></table></div></section>
<section class="panel"><h2>Invoices ({{ $invoices->count() }})</h2>
<div class="table-wrap"><table><thead><tr><th>Invoice</th><th>Order</th><th>Due</th><th>Total</th><th>Paid</th><th>Balance</th></tr></thead><tbody>
@forelse($invoices as $invoice)
<tr><td><a href="/billing/invoice/{{ $invoice->id }}">#{{ $invoice->id }} PDF</a></td><td>{{ $invoice->number }}</td><td>{{ $invoice->due_date }}</td><td>{{ number_format($invoice->total/100,2) }}</td><td>{{ number_format($invoice->paid/100,2) }}</td><td>{{ number_format(($invoice->total-$invoice->paid)/100,2) }}</td></tr>
@empty<tr><td colspan="6">No invoices issued.</td></tr>@endforelse
</tbody></table></div></section>
<section class="panel"><h2>Payments ({{ $payments->count() }})</h2>
<div class="table-wrap"><table><thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th>Amount</th></tr></thead><tbody>
@forelse($payments as $payment)
<tr><td><a href="/billing/receipt/{{ $payment->id }}">{{ $payment->reference }} PDF</a></td><td>{{ $payment->paid_on }}</td><td>{{ $payment->method }}</td><td>{{ number_format($payment->amount/100,2) }}</td></tr>
@empty<tr><td colspan="4">No payments recorded.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
