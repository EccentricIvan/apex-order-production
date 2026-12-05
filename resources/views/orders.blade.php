@extends('layout')
@section('title','Orders')
@section('bg','reception.jpg')
@section('content')
<header class="section-head"><h1>{{ auth()->user()->role === 'client' ? 'My orders' : 'Orders' }}</h1>
@if(in_array(auth()->user()->role,['admin','sales']))<a class="button" href="/orders/create">New order</a>@endif</header>
<x-page-photo image="reception.jpg" caption="Reception counters · commercial joinery" />
<section class="panel">
<form class="filters"><label>Search orders<input name="q" placeholder="Order number, title, or client" value="{{ request('q') }}"></label>
<label>Production stage<select name="stage"><option value="">All stages</option>@foreach(\App\Services\Workshop::STAGES as $stage)<option @selected(request('stage') === $stage)>{{ $stage }}</option>@endforeach</select></label><button class="button">Apply filters</button></form>
@include('_orders',['items'=>$orders])
@include('_pagination',['page'=>$orders])
</section>
@endsection
