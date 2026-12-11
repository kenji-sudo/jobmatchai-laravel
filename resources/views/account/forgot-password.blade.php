@extends('layouts.app')
@section('title', 'Reset password')
@php
    $email = old('email', old('Email', ''));
    $verificationId = old('VerificationId', '');
    $codeSent = trim((string) $verificationId) !== '';
@endphp
@section('content')
<section class="campus-split jm-auth-next">
<div class="campus-photo jm-auth-hero">
    <div class="jm54-auth-art" aria-hidden="true">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div>
<div class="jm-auth-brand"><strong>WCC JobMatch<span>AI</span></strong><p>Your next opportunity starts here.</p><i aria-hidden="true"></i></div>
</div>
<div class="campus-content auth-content">
<section class="card auth-card">
<span class="auth-school-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m3 8 9 6 9-6"/></svg></span>
<h1>Reset your password</h1>
@include('partials.validation-summary')
@if (! $codeSent)
    <p>Enter the email address you use to sign in. If it belongs to a student, alumni or employer account, we'll send a six-digit code.</p>
    <form method="post" action="/forgot-password/code" class="auth-form">@csrf
        <label for="reset-email">Email address</label>
        <span class="jm-auth-field jm-auth-email"><input id="reset-email" name="email" type="email" value="{{ $email }}" required autocomplete="username" maxlength="255" placeholder="Enter your email address"></span>
        <button class="button stretch">Send code</button>
    </form>
@else
    <div class="jm-verify-banner"><span class="jm-verify-icon" aria-hidden="true">{{ jm_icon('certificate') }}</span><div><strong>Secure password reset</strong><p>Use the latest six-digit code for <strong>{{ $email }}</strong>. Codes expire after 10 minutes.</p></div></div>
    @if (session('CodeSentNow'))<p class="csharp-alert success" role="status">If this email has an account, a code is on its way. A successful resend invalidates earlier codes.</p>@endif
        @if (app()->environment('local') && config('mail.default') === 'log')<p class="csharp-alert" role="note">Local test mode: emails are not sent. To see the code, run <code>php artisan jobmatch:last-code</code> in the project folder.</p>@endif
    <p class="post-sub">Wait 60 seconds between requests. If a resend fails, you may still use the previous unexpired code. Check Spam if necessary.</p>
    <form method="post" action="/forgot-password" class="auth-form">@csrf
        <input type="hidden" name="Email" value="{{ $email }}">
        <input type="hidden" name="VerificationId" value="{{ $verificationId }}">
        <label for="VerificationCode">Six-digit code</label>
        <input id="VerificationCode" name="VerificationCode" class="jm-otp-input" inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" required>
        <label for="NewPassword">New password</label>
        <span class="password-row jm-auth-lock">
            <input id="NewPassword" name="NewPassword" type="password" required minlength="8" maxlength="100" autocomplete="new-password">
            <button type="button" data-password aria-label="Show password">Show</button>
        </span>
        <label for="ConfirmPassword">Confirm new password</label>
        <input id="ConfirmPassword" name="ConfirmPassword" type="password" required autocomplete="new-password">
        <button class="button stretch">Change password</button>
    </form>
    <form method="post" action="/forgot-password/code">@csrf<input type="hidden" name="email" value="{{ $email }}"><input type="hidden" name="verificationId" value="{{ $verificationId }}"><button class="link-button">Didn't get it? Send a new code</button></form>
@endif
<p class="jm-auth-guide"><a href="/login">Back to sign in</a></p>
<p class="post-sub">Placement Office and admin accounts are reset by an administrator.</p>
</section>
</div>
</section>
@endsection
