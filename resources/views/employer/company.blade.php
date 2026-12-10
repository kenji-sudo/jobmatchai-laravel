@extends('layouts.app')
@section('title', 'Company Profile')
@section('portal', '1')
@section('content')
@php
    $isNew = ! $company;
    $verified = ! $isNew && $verified && ! $errors->any();
    $complete = collect([$form['CompanyName'], $form['Industry'], $form['Website'], $form['CompanyDescription']])->filter(fn ($v) => trim((string) $v) !== '')->count();
    $percent = $complete * 25;
    $knownIndustry = collect(\App\Support\Industries::ALL)->contains(fn ($i) => mb_strtolower($i) === mb_strtolower(trim((string) $form['Industry'])));
@endphp
<link rel="stylesheet" href="{{ jm_asset('/css/jobmatch-company-48.css') }}">
<div class="jm48-company">
<header class="jm48-hero jm54-banner"><div class="jm54-copy"><div><p class="jm48-kicker">WCC · EMPLOYER PORTAL</p><h1>Company profile</h1><p>Build a trusted company presence and connect with WCC talent.</p><span class="jm48-badge {{ $verified ? 'jm48-ok' : '' }}">{{ $verified ? '✓ Verified by the Placement Office' : ($isNew ? 'Profile not created' : 'Awaiting verification') }}</span></div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>
@if ($isNew)<div class="csharp-alert" role="status" style="border-color:#f5b301;background:#fffaeb;color:#7a4b00"><strong>Welcome! Your email is verified.</strong> Set up your company profile now. You can post vacancies after it is saved.</div>@endif
@include('partials.validation-summary')
<div class="jm48-grid">
<div class="jm48-main">
<section class="jm48-card">
    <div class="jm48-heading"><span class="jm48-icon">{{ jm_icon('certificate') }}</span><div><h2>Company verification &amp; trust</h2><p>Build credibility before publishing vacancies.</p></div></div>
    <div class="jm48-checks">
        <div><strong>Business registration</strong><p>Prepare SEC or DTI records, as applicable, for independent staff review.</p><span class="jm48-tag">Staff review required</span></div>
        <div><strong>Official website &amp; domain</strong><p>Provide your official website. A website alone does not prove legitimacy.</p><span class="jm48-tag">{{ trim((string) $form['Website']) === '' ? 'Not provided' : 'Provided · not independently checked here' }}</span></div>
        <div><strong>Recruiter authority</strong><p>Staff should confirm the recruiter's authority through an independent company contact.</p><span class="jm48-tag">Staff review required</span></div>
        <div><strong>Placement Office review</strong><p>Vacancy publication requires staff approval under the existing workflow.</p><span class="jm48-badge {{ $verified ? 'jm48-ok' : '' }}">{{ $verified ? 'Verified' : 'Not confirmed' }}</span></div>
    </div>
    <a class="jm48-link" href="/portal/contact-placement">Contact Placement Office →</a>
</section>
<section class="jm48-card" id="company-information">
    <div class="jm48-heading"><span class="jm48-icon">{{ jm_icon('briefcase') }}</span><div><h2>Company information</h2><p>Use accurate official details. Fields marked optional can be completed later.</p></div></div>
    <form method="post" action="/portal/company" data-highlight-required>@csrf
        <div class="jm48-fields">
            <label>Company name<input name="CompanyName" value="{{ $form['CompanyName'] }}" required maxlength="80" placeholder="Registered business name" @class(['input-validation-error' => $errors->has('CompanyName')])>@error('CompanyName')<span class="field-validation-error">{{ $message }}</span>@enderror</label>
            <label>Industry<select name="Industry" required @class(['input-validation-error' => $errors->has('Industry')])><option value="">Select your industry</option>@foreach (\App\Support\Industries::ALL as $industry)<option value="{{ $industry }}" @selected(mb_strtolower((string) $form['Industry']) === mb_strtolower($industry))>{{ $industry }}</option>@endforeach</select>@if (trim((string) $form['Industry']) !== '' && ! $knownIndustry)<small class="jm-field-error">Your saved industry "{{ $form['Industry'] }}" is not in the list. Choose one before saving.</small>@endif @error('Industry')<span class="field-validation-error">{{ $message }}</span>@enderror</label>
            <label class="jm48-wide">Official website (optional)<input name="Website" type="url" value="{{ $form['Website'] }}" maxlength="500" placeholder="https://" @class(['input-validation-error' => $errors->has('Website')])>@error('Website')<span class="field-validation-error">{{ $message }}</span>@enderror</label>
            <label class="jm48-wide">About the company (optional)<textarea name="CompanyDescription" maxlength="1000" rows="5" placeholder="Describe your organization and the work you do.">{{ $form['CompanyDescription'] }}</textarea>@error('CompanyDescription')<span class="field-validation-error">{{ $message }}</span>@enderror</label>
        </div>
        <div class="jm48-actions"><p>{{ $isNew ? 'Create your profile to begin staff review.' : 'Changing a verified profile sends it back to the Placement Office for review.' }}</p><button type="submit" class="button">{{ $isNew ? 'Create company profile' : 'Save changes' }}</button></div>
    </form>
</section>
<section class="jm48-card" id="verification-documents"><h2>Supporting documents &amp; recruiter contact</h2><p>Prepare your registration evidence, recruiter authorization and official contact details. Submit these only through the Placement Office’s approved private channel, not the public company description.</p><a class="button outline" href="/portal/contact-placement">Request verification guidance</a></section>
</div>
<aside class="jm48-side">
<section class="jm48-card"><p class="jm48-kicker">PROFILE READINESS</p><div class="jm48-progress-head"><h2>Profile completeness</h2><strong>{{ $percent }}%</strong></div><progress value="{{ $percent }}" max="100" aria-label="Profile completeness">{{ $percent }}%</progress><p>{{ $complete }} of 4 profile fields completed. Optional fields count toward this indicator, not verification.</p></section>
<section class="jm48-card"><h2>Verification checklist</h2><ul class="jm48-list"><li>Official business name</li><li>Applicable SEC / DTI evidence</li><li>Official company contact</li><li>Recruiter authorization</li><li>Placement Office approval</li></ul><p>Only staff can confirm verification. Completing this checklist does not grant approval.</p></section>
<section class="jm48-card jm48-tip"><div class="jm48-tip-mascot" aria-hidden="true">@include('partials.robot')</div><div><p class="jm48-kicker">TIPS FROM JAY-JAY</p><h2>Hire with confidence.</h2><p>Keep your company details accurate and never ask applicants to pay recruitment fees.</p><a class="jm48-link" href="/portal/assistant">Ask Jay-Jay →</a></div></section>
<section class="jm48-card"><h2>Candidate view preview</h2><p>Preview of the form's loaded company details, not a publication confirmation.</p><div class="jm48-preview"><span class="jm48-icon">{{ jm_icon('briefcase') }}</span><div><strong>{{ trim((string) $form['CompanyName']) === '' ? 'Your company name' : $form['CompanyName'] }}</strong><p>{{ trim((string) $form['Industry']) === '' ? 'Your industry' : $form['Industry'] }}</p></div></div><p class="jm48-description">{{ $form['CompanyDescription'] }}</p><span class="jm48-badge {{ $verified ? 'jm48-ok' : '' }}">{{ $verified ? 'Verified by Placement Office' : 'Not verified' }}</span></section>
</aside>
</div>
</div>
@endsection
