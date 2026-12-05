@extends('layout')
@section('title',$order ? 'Edit order' : 'New order')
@section('bg','lobby3.jpg')
@section('content')
<header class="section-head"><div><a href="{{ $order ? '/orders/'.$order->id : '/orders' }}">← Back to orders</a><h1>{{ $order ? 'Edit '.$order->number : 'New order' }}</h1></div></header>
<x-page-photo image="workshop.jpg" caption="Cut, join and finish · the Apex workshop" />
<form method="post" action="/orders{{ $order ? '/'.$order->id : '' }}" id="order-form">
@csrf
@if($order) @method('PUT') @endif
<section class="panel"><h2>Order details</h2>
<div class="form-grid">
<label>Project title<input name="title" value="{{ old('title',$order->title ?? '') }}" required maxlength="160"></label>
<label>Product category<select name="category_id" required><option value="">Select a category</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id',$order->category_id ?? null) == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
@foreach(['client'=>'Client','designer'=>'Designer'] as $key=>$label)
<label>{{ $label }}
<select name="{{ $key }}_id" required><option value="">Select {{ strtolower($label) }}</option>@foreach($people->get($key,[]) as $person)<option value="{{ $person->id }}" @selected(old($key.'_id',$order->{$key.'_id'} ?? null) == $person->id)>{{ $person->name }}</option>@endforeach</select>
</label>
@endforeach
<label>Order value<input type="number" name="price" step=".01" min=".01" value="{{ old('price',isset($order) ? number_format($order->price/100,2,'.','') : '') }}" required></label>
</div>
<label>Client specifications<textarea name="specifications" rows="5" required @readonly(($order->stage ?? '') === 'Design Approved')>{{ old('specifications',$order->specifications ?? '') }}</textarea></label>
</section>
<section class="panel"><h2>Production schedule</h2>
<label>Delivery due<input type="date" name="due_date" value="{{ old('due_date',$order->due_date ?? '') }}" required></label>
@php
    $locked = $order && auth()->user()->role !== 'admin';
    $initial = $schedule->map(fn ($row) => (array) $row)->all();
    $rows = old('assignments', $initial ?: [[]]);
    $rows = is_array($rows) && count($rows) ? array_slice(array_values($rows), 0, 50) : [[]];
@endphp
@if($locked)
@include('_schedule')
@else
<div id="assignments">
@foreach($rows as $index => $row)
@include('_assignment', ['index' => $index, 'row' => is_array($row) ? $row : []])
@endforeach
</div>
<template id="assignment-template">@include('_assignment', ['index' => 'INDEX', 'row' => []])</template>
<button type="button" class="button secondary" id="add-assignment">Add assignment</button>
@endif
<p id="availability" role="status"></p></section>
<section class="panel"><h2>Materials</h2>
<div class="form-grid">@forelse($materials as $material)
<label>{{ $material->name }} ({{ $material->unit }})<input type="number" name="materials[{{ $material->id }}]" min="0" data-material="{{ $material->id }}" value="{{ old('materials.'.$material->id,$quantities[$material->id] ?? 0) }}"><small id="stock-{{ $material->id }}"></small></label>
@empty<p>Add materials to inventory before creating an order.</p>@endforelse</div></section>
<button class="button">Save order</button>
</form>
<script>
const form = document.querySelector('#order-form');
const message = document.querySelector('#availability');
const assignments = document.querySelector('#assignments');
const add = document.querySelector('#add-assignment');
const template = document.querySelector('#assignment-template');
let pending;

async function checkAvailability() {
    pending?.abort();
    const request = new AbortController();
    pending = request;
    const rows = [...form.querySelectorAll('[data-assignment]')];
    const query = new URLSearchParams();
    @if($order) query.set('order', @json($order->id)); @endif
    rows.forEach((row, index) => {
        const craft = row.querySelector('[data-craft]').value;
        const date = row.querySelector('[data-date]').value;
        row.querySelector('output').textContent = craft && date ? 'Checking capacity…' : '';
        if (craft && date) {
            query.set('slots[' + index + '][craftsman]', craft);
            query.set('slots[' + index + '][date]', date);
        }
    });
    try {
        const response = await fetch('/availability?' + query, {signal: request.signal, headers: {Accept: 'application/json'}});
        if (!response.ok) throw new Error('Availability request failed');
        const data = await response.json();
        if (request.signal.aborted) return;
        message.textContent = '';
        rows.forEach((row, index) => {
            const hours = data.slots[index];
            row.querySelector('output').textContent = hours === undefined ? '' : hours + ' hours available on this date';
        });
        for (const material of form.querySelectorAll('[data-material]')) {
            document.getElementById('stock-' + material.dataset.material).textContent = data.stock[material.dataset.material] + ' available';
        }
    } catch (error) {
        if (request.signal.aborted) return;
        rows.forEach(row => row.querySelector('output').textContent = '');
        message.textContent = 'Live availability is unavailable. Stock and capacity will be checked when you save.';
    }
}

function syncRows() {
    const rows = [...assignments.querySelectorAll('[data-assignment]')];
    rows.forEach((row, index) => {
        row.querySelectorAll('[data-field]').forEach(input => {
            input.name = 'assignments[' + index + '][' + input.dataset.field + ']';
        });
        row.querySelector('[data-remove]').disabled = rows.length === 1;
    });
    add.disabled = rows.length >= 50;
}

if (assignments) {
    add.addEventListener('click', () => {
        assignments.append(template.content.cloneNode(true));
        syncRows();
        assignments.lastElementChild.querySelector('[data-craft]').focus();
    });
    assignments.addEventListener('click', event => {
        const remove = event.target.closest('[data-remove]');
        if (!remove) return;
        remove.closest('[data-assignment]').remove();
        syncRows();
        checkAvailability();
        add.focus();
    });
    assignments.addEventListener('change', event => {
        if (event.target.matches('[data-craft], [data-date]')) checkAvailability();
    });
    syncRows();
}
checkAvailability();
</script>
@endsection
