@extends('layout')
@section('title', 'Choose a new password')
@section('bg','frontenac.jpg')
@section('content')
<section class="login-hero"><img class="hero-photo" src="{{ asset('images/hero-interior.jpg') }}" alt="" aria-hidden="true"><span class="brand"><span class="mark">A</span><span>Apex <small>Furniture & Interiors</small></span></span><h1>Choose a new password.</h1><p>Use a strong password you do not use on another service.</p></section>
<section class="login-form"><form method="post" action="{{ route('password.update') }}">
    @csrf
    <h2>New password</h2>
    <input type="hidden" name="token" value="{{ $request->route('token') }}">
    <label>Email address<input type="email" name="email" value="{{ old('email', $request->email) }}" autocomplete="email" required></label>
    <label>New password<input type="password" name="password" autocomplete="new-password" required></label>
    <label>Confirm password<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
    <button class="button">Update password</button>
</form></section>
@endsection
