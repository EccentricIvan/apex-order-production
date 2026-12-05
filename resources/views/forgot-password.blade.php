@extends('layout')
@section('title', 'Forgot password')
@section('bg','lounge.jpg')
@section('content')
<section class="login-hero"><img class="hero-photo" src="{{ asset('images/hero-interior.jpg') }}" alt="" aria-hidden="true"><span class="brand"><span class="mark">A</span><span>Apex <small>Furniture & Interiors</small></span></span><h1>Let's get you back in.</h1><p>Request a password reset link using the email address on your account.</p></section>
<section class="login-form"><form method="post" action="{{ route('password.email') }}">
    @csrf
    <h2>Reset password</h2>
    <label>Email address<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus></label>
    <button class="button">Send reset link</button>
    <p><a href="{{ route('login') }}">Back to sign in</a></p>
</form></section>
@endsection
