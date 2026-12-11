@extends('layouts.app')
@section('title', 'Register')
@php
    use App\Rules\PersonName;
    $verificationId = old('VerificationId', '');
    $codeRequested = trim((string) $verificationId) !== '';
    $roleValue = (string) old('Role', '1');
    $roleValue = ['Student' => '1', 'Alumni' => '2', 'Employer' => '3'][$roleValue] ?? $roleValue;
@endphp
@section('content')
<section class="jm-future-registration {{ $codeRequested ? 'jm-registration-details' : 'jm-registration-email' }}" data-jm-register>
    <aside class="jm-future-hero">
        <div class="jm-hero-sticky">
            <img class="jm-campus-photo" src="/images/jobmatch/current/campus.jpg" alt="World Citi Colleges Quezon City campus">
            <div class="jm-hero-shade"></div>
            <div class="jm-hero-heading"><strong>WCC JobMatch<span>AI</span></strong><p>Career opportunities for<br>the WCC community</p></div>
            <div class="jm-hero-bottom">
                <div class="jm-hero-benefits">
                    <span>{{ jm_icon('briefcase') }} Discover opportunities</span>
                    <span>{{ jm_icon('chart') }} Build your career path</span>
                    <span>{{ jm_icon('team') }} Connect with industry partners</span>
                </div>
                <div class="jm-hero-jay" data-registration-mood="happy"><p data-jm-jay-text>Hi! I'm Jay-Jay, your career buddy at WCC!</p>{{ jm_robot() }}</div>
            </div>
        </div>
    </aside>
    <div class="jm-future-form">
        <ol class="jm-stepper" aria-label="Registration progress"><li data-step="1" class="{{ $codeRequested ? 'done' : 'active' }}"><b>1</b> Account details</li><li data-step="2" class="{{ $codeRequested ? 'active' : '' }}"><b>2</b> Verify account</li><li data-step="3"><b>3</b> Complete</li></ol>
        <h1>Create your account</h1><p class="jm-register-intro">Choose your account type, provide your information, and verify your email at the final step.</p>
        @include('partials.validation-summary')
        <form method="post" action="/register" class="jm-new-register-form" data-code-url="/registration/code">
            @csrf
            <fieldset class="jm-register-section"><legend>Account type</legend>
                <div class="jm-role-choices">
                @foreach ([['1', 'Student', 'graduation', 'Currently enrolled at WCC'], ['2', 'Alumni', 'certificate', 'A WCC graduate'], ['3', 'Employer', 'briefcase', 'Company or hiring partner']] as [$value, $name, $icon, $description])
                    <label class="jm-role-choice jm-choice-{{ $value }}"><input type="radio" name="Role" value="{{ $value }}" @checked($roleValue === $value) required><span class="jm-choice-body">{{ jm_icon($icon) }}<span><strong>{{ $name }}</strong><small>{{ $description }}</small></span></span></label>
                @endforeach
                </div>
            </fieldset>
            <fieldset class="jm-register-section"><legend>Personal information</legend><div class="jm-fields-three">
                <label>First name <input id="FirstName" name="FirstName" value="{{ old('FirstName') }}" required maxlength="100" data-person-name pattern="{{ PersonName::HTML_PATTERN }}" title="Letters and single spaces only. Numbers and symbols are not allowed." autocomplete="given-name">@error('FirstName')<span class="field-validation-error">{{ $message }}</span>@enderror</label>
                <label>Middle name (optional)<input id="MiddleName" name="MiddleName" value="{{ old('MiddleName') }}" maxlength="100" data-person-name pattern="{{ PersonName::HTML_PATTERN }}" title="Letters and single spaces only. Numbers and symbols are not allowed." autocomplete="additional-name">@error('MiddleName')<span class="field-validation-error">{{ $message }}</span>@enderror</label>
                <label>Last name <input id="LastName" name="LastName" value="{{ old('LastName') }}" required maxlength="100" data-person-name pattern="{{ PersonName::HTML_PATTERN }}" title="Letters and single spaces only. Numbers and symbols are not allowed." autocomplete="family-name">@error('LastName')<span class="field-validation-error">{{ $message }}</span>@enderror</label>
            </div><small class="jm-hint">Names: letters and single spaces only (ñ and accents are allowed).</small></fieldset>
            <div class="jm-role-details" data-role-details="1"><strong>Student career details</strong><label>Course / Program (optional)<select id="Program" name="Program"><option value="">Choose your program later</option>@foreach (\App\Support\AcademicPrograms::ALL as $code => $name)<option value="{{ $code }}" @selected(old('Program') === $code)>{{ $name }} ({{ $code }})</option>@endforeach</select></label><small>School records are verified separately by authorized staff.</small></div>
            <div class="jm-role-details" data-role-details="2" hidden><strong>Alumni career details</strong><p>Set up your graduate program and career information after registration.</p></div>
            <div class="jm-role-details" data-role-details="3" hidden><strong>Employer details</strong><p>Complete your company profile and employer verification after registration.</p></div>
            <fieldset class="jm-register-section"><legend>Account contact &amp; security</legend>
                <label>Email address<input id="Email" name="Email" value="{{ old('Email') }}" type="email" required maxlength="255" autocomplete="email"></label>
                <div class="jm-fields-two"><label>Password <span class="jm-password-wrap"><input id="Password" name="Password" type="password" minlength="8" maxlength="100" required autocomplete="new-password"><button type="button" data-show-password aria-label="Show password">{{ jm_icon('eye') }}</button></span></label><label>Confirm password<input id="ConfirmPassword" name="ConfirmPassword" type="password" minlength="8" maxlength="100" required autocomplete="new-password"></label></div>
                <div class="jm-password-meter" aria-hidden="true"><span></span></div><small data-password-hint>Use at least eight characters.</small>
                <label class="jm-consent"><input name="PrivacyAccepted" type="checkbox" value="true" @checked(old('PrivacyAccepted')) required> <span>I agree to the <a href="/privacy">Privacy Notice</a>.</span></label>
            </fieldset>
            <div class="jm-final-code"><strong>{{ jm_icon('certificate') }} Verify your email</strong><p>Send a six-digit code to your email after completing your details. Codes expire in 10 minutes.</p>
                <input id="VerificationId" name="VerificationId" type="hidden" value="{{ $verificationId }}">
                <div data-code-status role="status" aria-live="polite">{{ $codeRequested ? 'Enter the latest code sent to your email.' : '' }}</div>
                <small>Already have an account? <a href="/login">Sign in</a> or <a href="/forgot-password">reset your password</a>.</small>
                <label class="jm-code-label" data-code-entry @if (! $codeRequested) hidden @endif>Email verification code<input id="VerificationCode" name="VerificationCode" class="jm-six-code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="{{ $codeRequested ? 'one-time-code' : 'off' }}" @disabled(! $codeRequested) required></label>
                <button type="button" class="button outline" data-send-code>{{ $codeRequested ? 'Resend code' : 'Send verification code' }}</button>
                <small data-code-timer></small><noscript>Enable JavaScript to request your email verification code.</noscript>
                @if (app()->environment('local') && config('mail.default') === 'log')<p class="csharp-alert" role="note">Local test mode: emails are not sent. To see the code, run <code>php artisan jobmatch:last-code</code> in the project folder.</p>@endif
                <p class="jm-security-note">Never share your code. A successful resend invalidates previous codes.</p>
            </div>
            <div class="jm-register-actions"><a href="/login">Back to Login</a><button type="submit" class="button" data-create-account @disabled(! $codeRequested)>Create account →</button></div>
        </form>
        <a class="jm-register-help" href="/getting-started#register-guide">Registration guide</a>
    </div>
</section>
@endsection
