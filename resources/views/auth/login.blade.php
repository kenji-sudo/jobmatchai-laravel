@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="card" style="max-width:440px;margin:30px auto">
    <h1>Sign in to JobMatchAI</h1>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label for="email">Email address</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        <label for="password">Password</label>
        <input id="password" type="password" name="password" required autocomplete="current-password">
        <label class="check"><input type="checkbox" name="remember"> Keep me signed in</label>
        <p><button class="btn" style="width:100%">Sign in</button></p>
    </form>
    <p class="small muted">No account? <a href="{{ route('register') }}">Create one</a>.</p>
</div>
@endsection
