@extends('layouts.app')
@section('title', 'Verify your email')
@section('content')
<div class="card" style="max-width:560px;margin:30px auto">
    <h1>Verify your email address</h1>
    <p>We sent a verification link to <strong>{{ auth()->user()->email }}</strong>. Open it to activate your account.</p>
    @if (auth()->user()->role === \App\Enums\UserRole::Employer)
        <p class="muted small">After verifying, you will go straight to your company profile setup.</p>
    @endif
    <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn">Resend verification email</button></form>
</div>
@endsection
