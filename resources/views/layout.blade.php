<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title','Workspace') · Apex</title><link rel="icon" type="image/svg+xml" href="{{ asset('images/apex-mark.svg') }}"><link rel="stylesheet" href="{{ asset('apex.css') }}?v={{ filemtime(public_path('apex.css')) }}">@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
@php($pageBg = trim($__env->yieldContent('bg')) ?: 'lobby.jpg')
<body class="{{ auth()->check() ? 'workspace' : 'signed-out' }}" style="--page-bg:url('{{ asset('images/'.$pageBg) }}')">
@auth
@php($role = auth()->user()->role)
<aside class="sidebar">
<a class="brand" href="/"><span class="mark">A</span><span>Apex <small>Furniture & Interiors</small></span></a>
<nav aria-label="Main navigation">
<span class="nav-label">Workspace</span>
<a @class(['selected'=>request()->is('/')]) href="/">Overview</a>
<a @class(['selected'=>request()->is('orders*')]) href="/orders">{{ $role === 'client' ? 'My orders' : 'Orders' }}</a>
@if(in_array($role,['admin','accountant','client']))
<a @class(['selected'=>request()->is('billing*')]) href="/billing">{{ $role === 'client' ? 'Invoices & receipts' : 'Billing' }}</a>
@endif
@if(in_array($role,['admin','accountant']))<a @class(['selected'=>request()->is('reports*')]) href="/reports">Reports</a>@endif
@if($role === 'admin')
<span class="nav-label">Administration</span>
@foreach(['clients'=>'Clients','employees'=>'Employees','categories'=>'Product categories','materials'=>'Materials'] as $key=>$label)
<a @class(['selected'=>request()->is('directory/'.$key)]) href="/directory/{{ $key }}">{{ $label }}</a>
@endforeach
@endif
</nav>
<figure class="sidebar-photo"><img src="{{ asset('images/lobby.jpg') }}" alt="Apex interior lounge with custom seating"><figcaption>Apex interiors</figcaption></figure>
<div class="profile"><strong>{{ auth()->user()->name }}</strong><small>{{ ucfirst($role) }}</small><form method="post" action="/logout">@csrf<button class="subtle">Sign out</button></form></div>
</aside>
@endauth
<main>
@auth
<header class="topbar">
<div><span class="eyebrow">Apex workspace</span><strong>@yield('title','Overview')</strong></div>
<div class="topbar-meta"><span>{{ now()->format('l, j F Y') }}</span><x-status-badge :status="ucfirst(auth()->user()->role)" class="hidden sm:inline-block" /><span class="avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span></div>
</header>
@endauth
@if($errors->any())<x-alert type="error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></x-alert>@endif
@if(session('success'))<x-alert>{{ session('success') }}</x-alert>@endif
@if(session('error'))<x-alert type="error">{{ session('error') }}</x-alert>@endif
@yield('content')
@auth
<footer class="site-footer">
<span>&copy; {{ date('Y') }} Apex Custom Furniture &amp; Commercial Interiors Ltd</span>
<span>Order &amp; production management</span>
</footer>
@endauth
</main>
</body>
</html>
