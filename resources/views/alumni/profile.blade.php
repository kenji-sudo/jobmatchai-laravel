@extends('layouts.app')
@section('title', 'Alumni Profile')
@section('portal', '1')
@section('content')
@php $year = old('GraduationYear', $form['graduation_year'] ?: ''); @endphp
<link rel="stylesheet" href="{{ jm_asset('/css/jobmatch-alumni-52.css') }}">
<div class="al52"><header class="al52-hero jm54-banner"><div class="jm54-copy"><div><p class="al52-kicker">WCC · ALUMNI CAREER CENTER</p><h1>Your experience. Your next chapter.</h1><p>Keep your education and professional background current.</p></div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>
@include('partials.validation-summary')
<form method="post" action="/portal/alumni" class="card guide-section">@csrf
<h2>Education &amp; professional background</h2>
@if ($suggested)<p class="al52-note">Missing fields were suggested from your private resume. Check every suggestion before saving; your existing details are preserved.</p>@endif
<p>Enter your actual graduation year and program. Resume information does not verify alumni eligibility.</p><div class="csharp-form-grid">
@include('partials.program-select', ['program' => old('Program', $form['program'])])
<label>Year graduated<input name="GraduationYear" type="number" value="{{ $year }}" min="1000" max="{{ $maxYear }}" required placeholder="2025"></label>
<label>Current employer (optional)<input name="CurrentEmployer" value="{{ old('CurrentEmployer', $form['employer']) }}" maxlength="100"></label>
<label>Current position (optional)<input name="CurrentPosition" value="{{ old('CurrentPosition', $form['position']) }}" maxlength="50"></label>
</div><label>Skills and experience summary<textarea name="SkillsSummary" rows="4" maxlength="2000" placeholder="Your strengths, tools and experience">{{ old('SkillsSummary', $form['summary']) }}</textarea></label><div class="workflow-actions"><a href="/jobs">Explore opportunities</a><button class="button">Save profile</button></div></form>
<div class="al52-actions"><a class="button outline" href="/portal/alumni-resume">Manage resume →</a><a class="button outline" href="/portal/profile">View profile</a></div></div>
@endsection
