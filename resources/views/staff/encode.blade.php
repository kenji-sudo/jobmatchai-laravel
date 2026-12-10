@extends('layouts.app')
@section('title', 'Encode companies and vacancies')
@section('portal', '1')
@section('content')
@php $c = $company; $draft = $job; @endphp
<link rel="stylesheet" href="{{ jm_asset('/css/jobmatch-vacancies-50.css') }}">
<div class="jm50-vacancies">
<header class="jm50-hero"><div>
    <p class="jm50-kicker">WCC · CAREER CENTER</p>
    <h1>Encode companies and vacancies</h1>
    <p>The Career Center enters partner companies and their vacancies on the employers' behalf. Companies and vacancies you encode as a Placement Officer are verified and published right away.</p>
    <div class="page-actions"><a class="button" href="#company">Add a company</a> <a class="button outline" href="#vacancy">Encode a vacancy</a></div>
</div></header>

<section id="company" class="card guide-section">
    <h2>1. Add a partner company</h2>
    <form method="post" action="/staff/encode/company" class="jm50-form" data-highlight-required novalidate>@csrf
        @if ($anchor === 'company')@include('partials.form-errors', ['title' => 'The company cannot be added yet. Fix the highlighted fields:'])@endif
        <div class="csharp-form-grid">
            <label>Company name<input name="Company[CompanyName]" value="{{ $c['CompanyName'] ?? '' }}" maxlength="80" required></label>
            <label>Industry<select name="Company[Industry]" required><option value="">Select an industry</option>@foreach (\App\Support\Industries::ALL as $industry)<option value="{{ $industry }}" @selected(($c['Industry'] ?? '') === $industry)>{{ $industry }}</option>@endforeach</select></label>
            <label>Website (optional)<input type="url" name="Company[Website]" value="{{ $c['Website'] ?? '' }}" maxlength="500" placeholder="https://"></label>
        </div>
        <label>Company description (optional)<textarea name="Company[CompanyDescription]" rows="3" maxlength="1000">{{ $c['CompanyDescription'] ?? '' }}</textarea></label>
        <h3>Company contact person</h3>
        <div class="csharp-form-grid">
            <label>Contact first name<input name="Company[ContactFirstName]" value="{{ $c['ContactFirstName'] ?? '' }}" maxlength="50" required data-person-name pattern="{{ \App\Rules\PersonName::HTML_PATTERN }}" title="Letters and single spaces only."></label>
            <label>Contact last name<input name="Company[ContactLastName]" value="{{ $c['ContactLastName'] ?? '' }}" maxlength="50" required data-person-name pattern="{{ \App\Rules\PersonName::HTML_PATTERN }}" title="Letters and single spaces only."></label>
            <label>Contact email<input type="email" name="Company[ContactEmail]" value="{{ $c['ContactEmail'] ?? '' }}" maxlength="254" required></label>
        </div>
        <p class="jm-hint">The contact receives no password. They can open the employer account later with "Forgot password" on the sign-in page.</p>
        <div class="form-footer"><button class="button">Add company</button></div>
    </form>
</section>

<section id="vacancy" class="card guide-section">
    <h2>2. Encode a vacancy</h2>
    @if ($companies->isEmpty())
        <p>No companies yet. Add a company above first.</p>
    @else
    <form method="post" action="/staff/encode/job" class="jm50-form" data-highlight-required novalidate>@csrf
        @if ($anchor === 'vacancy')@include('partials.form-errors')@endif
        <div class="csharp-form-grid">
            <label>Company<select name="employerId" required><option value="">Choose a company</option>@foreach ($companies as $co)<option value="{{ $co->id }}" @selected($employerId === $co->id)>{{ $co->company }} · {{ $co->industry }}{{ $co->verified ? '' : ' (not verified)' }}</option>@endforeach</select></label>
            <label>Job title<input name="Title" value="{{ $draft['Title'] ?? '' }}" maxlength="50" required></label>
            <label>Location<input name="Location" value="{{ $draft['Location'] ?? '' }}" maxlength="100" required placeholder="e.g. Quezon City or Remote"></label>
            <label>Employment type<select name="EmploymentType">@foreach (\App\Models\JobPosting::TYPES as $value => $text)<option value="{{ $value }}" @selected(($draft['EmploymentType'] ?? 'FullTime') === $value)>{{ $text }}</option>@endforeach</select></label>
            <label>Application deadline (optional)<input type="date" name="Deadline" value="{{ $draft['Deadline'] ?? '' }}" min="{{ \App\Services\Career\VacancyForm::philippineToday() }}"></label>
            <label>Minimum experience (years)<input type="number" name="MinExperienceYears" min="0" max="50" value="{{ $draft['MinExperienceYears'] ?? 0 }}"></label>
            <label>Minimum salary in PHP (optional)<input type="number" name="MinSalary" value="{{ $draft['MinSalary'] ?? '' }}" min="0" step="0.01"></label>
            <label>Maximum salary in PHP (optional)<input type="number" name="MaxSalary" value="{{ $draft['MaxSalary'] ?? '' }}" min="0" step="0.01"></label>
        </div>
        <label>Description and how to apply<textarea name="Description" rows="5" required>{{ $draft['Description'] ?? '' }}</textarea></label>
        <label>Other qualifications (optional)<textarea name="Requirements" maxlength="600" rows="3">{{ $criteria->notes }}</textarea></label>
        <div class="jm50-criteria">@include('partials.vacancy-criteria')</div>
        <div class="form-footer"><button class="button">Encode vacancy</button></div>
    </form>
    @endif
</section>
</div>
<script src="{{ jm_asset('/js/jobmatch-vacancies-50.js') }}" defer></script>
@endsection
