<!doctype html><html lang="en"><meta charset="utf-8"><title>{{ ucfirst($type) }}</title><style>body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#153628}header{border-bottom:2px solid #153628;padding-bottom:12px}th,td{padding:10px;border-bottom:1px solid #ccc;text-align:left}table{width:100%;border-collapse:collapse}</style>
<header>Apex Custom Furniture & Commercial Interiors Ltd</header>
<h1>{{ $payment ? 'Payment receipt #'.$payment->id : 'Invoice #'.$invoice->id }}</h1>
<p>{{ $invoice->client }}{{ $invoice->company ? ' · '.$invoice->company : '' }}<br>{{ $invoice->email }}</p>
<p>{{ $invoice->number }} · {{ $invoice->title }}</p>
<table>
@if($payment)
<tr><th>Invoice</th><td>#{{ $invoice->id }}</td></tr><tr><th>Payment date</th><td>{{ $payment->paid_on }}</td></tr><tr><th>Reference</th><td>{{ $payment->reference }}</td></tr><tr><th>Method</th><td>{{ $payment->method }}</td></tr><tr><th>Amount received</th><td>{{ number_format($payment->amount/100,2) }}</td></tr>
@else
<tr><th>Issued</th><td>{{ substr($invoice->created_at,0,10) }}</td></tr><tr><th>Due date</th><td>{{ $invoice->due_date }}</td></tr><tr><th>Invoice total</th><td>{{ number_format($invoice->total/100,2) }}</td></tr><tr><th>Paid to date</th><td>{{ number_format($invoice->paid/100,2) }}</td></tr><tr><th>Balance due</th><td>{{ number_format(($invoice->total-$invoice->paid)/100,2) }}</td></tr>
@endif
</table></html>