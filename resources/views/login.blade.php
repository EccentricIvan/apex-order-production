@extends('layout')
@section('title','Sign in')
@section('bg','hero-interior.jpg')
@section('content')
<section class="login-hero"><img class="hero-photo" src="{{ asset('images/hero-interior.jpg') }}" alt="" aria-hidden="true"><span class="brand"><span class="mark">A</span><span>Apex <small>Furniture & Interiors</small></span></span><h1>Commercial orders.<br>Made to measure.</h1><p>Orders, workshop production, and client billing in one workspace.</p></section>
<section class="login-form"><form method="post" action="/login">
@csrf
<h2>Sign in</h2>
<label>Email address<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
<label>Password<input type="password" name="password" autocomplete="current-password" required></label>
<button class="button">Sign in</button><p><a href="{{ route('password.request') }}">Forgot your password?</a></p><p>New client? <a href="{{ route('register') }}">Create an account</a></p></form></section>
@endsection
