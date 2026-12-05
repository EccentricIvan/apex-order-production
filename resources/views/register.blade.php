@extends('layout')
@section('title', 'Create client account')
@section('bg','lobby2.jpg')
@section('content')
<section class="login-hero"><img class="hero-photo" src="{{ asset('images/hero-interior.jpg') }}" alt="" aria-hidden="true"><span class="brand"><span class="mark">A</span><span>Apex <small>Furniture & Interiors</small></span></span><h1>Workspaces built around your business.</h1><p>Create a client account to follow orders, review approved designs and view invoices.</p></section>
<section class="login-form"><form method="post" action="{{ route('register.store') }}">
    @csrf
    <h2>Create account</h2>
    <label>Full name<input name="name" value="{{ old('name') }}" autocomplete="name" required></label>
    <label>Email address<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
    <label>Company (optional)<input name="company" value="{{ old('company') }}" autocomplete="organization"></label>
    <label>Phone (optional)<input name="phone" value="{{ old('phone') }}" autocomplete="tel"></label>
    <label>Password (at least 12 characters)<input type="password" name="password" autocomplete="new-password" required></label>
    <label>Confirm password<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
    <button class="button">Create client account</button>
    <p><a href="{{ route('login') }}">Already registered? Sign in</a></p>
</form></section>
@endsection
