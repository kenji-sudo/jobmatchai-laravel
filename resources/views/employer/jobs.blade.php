@extends('layouts.app')
@section('title', 'Vacancies')
@section('portal', '1')
@section('content')
@php
    $hasDraft = trim((string) ($draft['Title'] ?? '')) !== '' || trim((string) ($draft['Description'] ?? '')) !== '';
    $state = function ($job) use ($verified) {
        if (! $job->is_active) return ['Closed', ''];
        if ($job->deadline && $job->deadline->lte(now())) return ['Deadline passed', 'wait'];
        return $job->approval?->Approved ? ['Published', 'ok'] : ['Awaiting review', 'wait'];
    };
@endphp
<link rel="stylesheet" href="{{ jm_asset('/css/jobmatch-vacancies-50.css') }}">
<div class="jm50-vacancies">
<header class="jm50-hero jm54-banner"><div class="jm54-copy"><div>
        <p class="jm50-kicker">WCC · EMPLOYER PORTAL</p>
        <h1>Vacancies</h1>
        <p>Post vacancies with clear matching criteria. The Placement Office reviews each one before candidates can see it.</p>
        <div class="page-actions"><a class="button" href="#create" data-open-details="create">Post a vacancy</a></div>
    </div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>
@unless ($verified)
    <p class="csharp-alert" role="status">Your company is awaiting verification by the Placement Office. You can prepare vacancies now; they are published after your company is verified and each vacancy is approved.</p>
@endunless

<section class="card guide-section">
    <div class="workflow-list-heading"><h2>Your vacancies</h2><span class="workflow-chip">{{ $jobs->count() }}</span></div>
    @if ($jobs->isEmpty())
        <p>You have not posted a vacancy yet. Use <strong>Post a vacancy</strong> to create your first one.</p>
    @endif
    @foreach ($jobs as $job)
        @php [$label, $css] = $state($job); $applicants = (int) ($counts[$job->id] ?? 0); @endphp
        <div class="vacancy-row">
            <div>
                <h3><a href="/jobs/{{ $job->id }}">{{ $job->title }}</a></h3>
                <p>{{ $job->location }} · {{ $job->typeLabel() }}@if ($job->deadline) · Closes {{ $job->deadline->copy()->setTimezone('Asia/Manila')->format('M j, Y') }}@endif · {{ $applicants }} applicant{{ $applicants === 1 ? '' : 's' }}</p>
            </div>
            <span class="status-pill {{ $css }}">{{ $label }}</span>
            <div class="page-actions">
                <a class="button outline" href="/portal/manage-jobs/{{ $job->id }}/edit">Edit</a>
                <form method="post" action="/portal/manage-jobs/{{ $job->id }}/{{ $job->is_active ? 'close' : 'reopen' }}">@csrf<button class="button outline">{{ $job->is_active ? 'Close' : 'Reopen' }}</button></form>
            </div>
        </div>
    @endforeach
</section>

<details id="create" class="card guide-section create-panel" @if ($jobs->isEmpty() || $hasDraft || session('FieldErrors')) open @endif>
    <summary><h2>Post a vacancy</h2><span>Title, description and matching criteria</span></summary>
    <form method="post" action="/portal/manage-jobs" class="jm50-form" data-highlight-required novalidate>
        @include('partials.form-errors')@csrf
        <div class="jm50-columns"><div class="jm50-column"><section class="jm50-card">
        <h3 class="form-section-title"><span>1</span> Basics</h3>
        <div class="csharp-form-grid">
            <label>Job title<input name="Title" value="{{ $draft['Title'] ?? '' }}" maxlength="50" required></label>
            <label>Location<input name="Location" value="{{ $draft['Location'] ?? '' }}" maxlength="100" required placeholder="e.g. Quezon City or Remote"></label>
            <label>Employment type<select name="EmploymentType">@foreach (\App\Models\JobPosting::TYPES as $value => $text)<option value="{{ $value }}" @selected(($draft['EmploymentType'] ?? 'FullTime') === $value)>{{ $text }}</option>@endforeach</select></label>
            <label>Application deadline (optional) <small>Philippine time; the listing closes at the end of that day.</small><input type="date" name="Deadline" value="{{ $draft['Deadline'] ?? '' }}" min="{{ \App\Services\Career\VacancyForm::philippineToday() }}"></label>
        </div>
        </section><section class="jm50-card"><h3 class="form-section-title"><span>2</span> Description &amp; how to apply</h3><label>Description and how to apply<textarea name="Description" rows="5" required>{{ $draft['Description'] ?? '' }}</textarea></label>

        </section><section class="jm50-card"><h3 class="form-section-title"><span>3</span> Requirements</h3>
        <div class="csharp-form-grid">
            <label>Minimum experience (years)<input type="number" name="MinExperienceYears" min="0" max="50" value="{{ $draft['MinExperienceYears'] ?? 0 }}"></label>
            <label>Preferred skills (optional) <small>Nice-to-have skills; not used for scoring.</small><input name="PreferredSkills" value="{{ $draft['PreferredSkills'] ?? '' }}" maxlength="150"></label>
        </div>
        <label>Other qualifications (optional) <small>Duties-related qualifications not covered by the matching criteria below.</small><textarea name="Requirements" maxlength="600" rows="3">{{ $criteria->notes }}</textarea></label>
        </section></div><div class="jm50-column"><section class="jm50-card"><h3 class="form-section-title"><span>4</span> Matching criteria</h3><div class="jm50-criteria">@include('partials.vacancy-criteria')</div></section>

        <section class="jm50-card"><h3 class="form-section-title"><span>5</span> Salary (optional)</h3>
        <div class="csharp-form-grid">
            <label>Minimum salary in PHP (optional)<input type="number" name="MinSalary" value="{{ $draft['MinSalary'] ?? '' }}" min="0" step="0.01"></label>
            <label>Maximum salary in PHP (optional)<input type="number" name="MaxSalary" value="{{ $draft['MaxSalary'] ?? '' }}" min="0" step="0.01"></label>
        </div>
        </section></div></div>
        <div class="form-footer jm50-submit">
            <p>After you submit, the Placement Office reviews the vacancy before candidates can see it.</p>
            <button class="button">Submit for review</button>
        </div>
    </form>
</details>
</div>
<script src="{{ jm_asset('/js/jobmatch-vacancies-50.js') }}" defer></script>
@endsection
