@extends('layout')
@section('title',ucfirst($section))
@section('content')
@php($person = in_array($section,['clients','employees']))
@php($title = $section === 'categories' ? 'Product categories' : ucfirst($section))
<header class="section-head"><h1>{{ $title }}</h1></header>
<section class="panel"><h2>Add record</h2>@include('_directory-form',['row'=>null])</section>
<section class="panel">
<form class="filters"><label>Search {{ strtolower($title) }}<input name="q" value="{{ request('q') }}" placeholder="Name"></label><button class="button">Search</button></form>
@forelse($rows as $row)
<details class="entry" @if(old('_record') == $row->id) open @endif><summary><strong>{{ $row->name }}</strong> @if($person)<small>{{ $row->email }} · {{ ucfirst($row->role) }} · {{ $row->disabled_at ? 'Disabled' : 'Active' }}</small>@elseif($section === 'materials')<small>{{ $row->stock }} {{ $row->unit }} available</small>@endif</summary>
@include('_directory-form')
</details>
@empty<p>No records found.</p>@endforelse
@include('_pagination',['page'=>$rows])
</section>
@endsection