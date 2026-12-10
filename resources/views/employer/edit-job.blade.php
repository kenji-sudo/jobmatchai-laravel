@extends('layouts.app')
@section('title', 'Edit opportunity')
@section('portal', '1')
@section('content')
<a class="back-link" href="/portal/manage-jobs">← Vacancies</a><section class="workflow-hero jm54-banner"><div class="jm54-copy"><div><p class="eyebrow">Hiring</p><h1>Edit vacancy</h1><p>Changes return this vacancy to staff review before it is published.</p></div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></section>
<section class="card guide-section"><form method="post" action="/portal/manage-jobs/{{ $job->id }}/edit" data-highlight-required novalidate>@include('partials.form-errors', ['title' => 'The vacancy cannot be saved yet. Fix the highlighted fields:'])@csrf<div class="csharp-form-grid">
<label>Job title<input name="Title" value="{{ $form['Title'] ?? '' }}" required maxlength="50"></label>
<label>Location<input name="Location" value="{{ $form['Location'] ?? '' }}" required maxlength="100"></label>
<label>Employment type<select name="EmploymentType">@foreach (\App\Models\JobPosting::TYPES as $value => $text)<option value="{{ $value }}" @selected(($form['EmploymentType'] ?? 'FullTime') === $value)>{{ $text }}</option>@endforeach</select></label>
<label>Experience in years<input name="MinExperienceYears" value="{{ $form['MinExperienceYears'] ?? 0 }}" type="number" min="0" max="50"></label>
<label>Minimum salary<input name="MinSalary" value="{{ $form['MinSalary'] ?? '' }}" type="number" min="0" step="0.01"></label>
<label>Maximum salary<input name="MaxSalary" value="{{ $form['MaxSalary'] ?? '' }}" type="number" min="0" step="0.01"></label>
<label>Deadline · Philippine time<input name="Deadline" value="{{ $form['Deadline'] ?? '' }}" type="date" min="{{ \App\Services\Career\VacancyForm::philippineToday() }}"></label>
<label>Preferred skills<input name="PreferredSkills" value="{{ $form['PreferredSkills'] ?? '' }}" maxlength="150"></label></div>
<label>Description<textarea name="Description" rows="6" required>{{ $form['Description'] ?? '' }}</textarea></label>
<label>Other qualifications <small>Duties-related qualifications not covered by the matching criteria below.</small><textarea name="Requirements" rows="3" maxlength="600">{{ $criteria->notes }}</textarea></label>
@include('partials.vacancy-criteria')
<button class="button">Save for review</button></form></section>
@endsection
