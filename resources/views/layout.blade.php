<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title','Workspace') · Apex</title><link rel="stylesheet" href="{{ asset('apex.css') }}"></head>
<body class="{{ auth()->check() ? 'workspace' : 'signed-out' }}">
@auth
@php($role = auth()->user()->role)
<aside class="sidebar">
<a class="brand" href="/"><span class="mark">A</span><span>Apex <small>Furniture & Interiors</small></span></a>
<nav aria-label="Main navigation">
<a @class(['selected'=>request()->is('/')]) href="/">Overview</a>
<a @class(['selected'=>request()->is('orders*')]) href="/orders">{{ $role === 'client' ? 'My orders' : 'Orders' }}</a>
@if(in_array($role,['admin','accountant','client']))
<a @class(['selected'=>request()->is('billing*')]) href="/billing">{{ $role === 'client' ? 'Invoices & receipts' : 'Billing' }}</a>
@endif
@if(in_array($role,['admin','accountant']))<a @class(['selected'=>request()->is('reports*')]) href="/reports">Reports</a>@endif
@if($role === 'admin')
<hr>
@foreach(['clients'=>'Clients','employees'=>'Employees','categories'=>'Product categories','materials'=>'Materials'] as $key=>$label)
<a @class(['selected'=>request()->is('directory/'.$key)]) href="/directory/{{ $key }}">{{ $label }}</a>
@endforeach
@endif
</nav>
<div class="profile"><strong>{{ auth()->user()->name }}</strong><small>{{ ucfirst($role) }}</small><form method="post" action="/logout">@csrf<button class="subtle">Sign out</button></form></div>
</aside>
@endauth
<main>
@if($errors->any())<x-alert type="error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></x-alert>@endif
@if(session('success'))<x-alert>{{ session('success') }}</x-alert>@endif
@if(session('error'))<x-alert type="error">{{ session('error') }}</x-alert>@endif
@yield('content')
</main>
</body>
</html>