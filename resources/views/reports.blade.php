@extends('layout')
@section('title','Reports')
@section('bg','conference.jpg')
@section('content')
<header class="section-head"><h1>Reports</h1></header>
<x-page-photo image="entrance.jpg" caption="Entrance joinery · completed fit-out" />
<nav class="tabs" aria-label="Report types">@foreach(['sales'=>'Daily sales','pipeline'=>'Production pipeline','unpaid'=>'Unpaid invoices','revenue'=>'Cash receipts'] as $key=>$title)<a class="button {{ $key===$report ? '' : 'secondary' }}" href="/reports/{{ $key }}">{{ $title }}</a>@endforeach</nav>
<section class="panel"><h2>{{ $heading }}</h2><form class="filters"><label>From<input type="date" name="from" value="{{ $from }}" required></label><label>To<input type="date" name="to" value="{{ $to }}" required></label><button class="button">Apply date range</button></form>
<div class="tabs">@foreach(['pdf'=>'PDF','xlsx'=>'Excel','csv'=>'CSV'] as $format=>$label)<a class="button secondary" href="/reports/{{ $report }}/{{ $format }}?{{ http_build_query(compact('from','to')) }}">Download {{ $label }}</a>@endforeach</div>
<div class="table-wrap"><table><thead><tr>@foreach($columns as $column)<th>{{ $column }}</th>@endforeach</tr></thead><tbody>
@forelse($rows as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
@empty<tr><td colspan="{{ count($columns) }}">No results in this date range.</td></tr>@endforelse
</tbody></table></div>@include('_pagination')</section>
@endsection
