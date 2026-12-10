@extends('layouts.app')
@section('title', 'Resume')
@section('portal', '1')
@section('content')
@php $text = trim((string) $student?->resume_text) === '' ? $draft : $student->resume_text; $hasText = trim((string) $text) !== ''; @endphp
<link rel="stylesheet" href="{{ jm_asset('/css/jobmatch-resume-56.css') }}">
<div class="studio22 resume56">
<header class="studio-hero jm54-banner"><div class="jm54-copy"><div><p class="studio-kicker">RESUME STUDIO</p><h1>Improve your resume and profile before applying.</h1><p>Review your document, skills and career details in one private workspace.</p></div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>Let’s get your resume career-ready.</p></div></div></header>
<div class="studio-columns"><div class="studio-main">
<nav class="studio-actions" aria-label="Resume actions">
<a href="#studio-upload">{{ jm_icon('upload') }}<strong>{{ $hasText ? 'Replace resume' : 'Upload resume' }}</strong><small>PDF or DOCX</small></a>
@if ($hasOriginal)<a href="/portal/resume/download"><span aria-hidden="true">↓</span><strong>Download original</strong><small>Your private document</small></a>@endif
<a href="/portal/profile">{{ jm_icon('user') }}<strong>Review profile</strong><small>Career background</small></a>
<a href="/portal/skills">{{ jm_icon('layers') }}<strong>Review skills</strong><small>Skills &amp; credentials</small></a>
</nav>
@include('partials.validation-summary')@if ($error) <p class="csharp-alert">{{ $error }}</p> @endif
@if ($hasOriginal && $student && trim((string) $student->resume_text) === '')<form method="post" action="/portal/resume/import-saved" class="card guide-section">@csrf<h2>Link your saved resume</h2><p>Import the private document already on file and add its recognized skills to your profile.</p><button class="button">Import saved resume</button></form>@endif
<section id="studio-upload" class="card guide-section studio-upload">
    <h2>{{ $hasText ? 'Replace your resume' : 'Upload your resume' }}</h2>
    <form method="post" action="/portal/resume" enctype="multipart/form-data">@csrf
        <div class="jm-ref-resume-grid"><div class="jm-ref-upload">
        {{ jm_icon('upload') }}
        <label for="resume-file">Resume file <small>Text-based PDF or Word (.docx), up to 30 MB. Scanned images cannot be read.</small></label>
        <input id="resume-file" type="file" name="file" accept=".pdf,.docx" required>
        </div><div class="jm-ref-analysis"><h3>AI resume analysis</h3><p>Review detected skills and background before updating your career profile.</p>
        <p><label><input type="checkbox" name="useAi" value="true"> Allow Gemini to analyze the masked resume text for additional skills. Masking may not remove every personal detail. Without consent, local scanning still works.</label></p><p><label><input type="checkbox" name="shareNewSkills" value="true"> Add new skill names to my profile and the shared skills catalog. Check your resume skill list for private details first. Existing catalog skills are linked automatically.</label></p></div></div><div class="form-footer">
            <p>Recognized catalog skills are added to <a href="/portal/skills">Skills &amp; certifications</a>, where you can review them.</p>
            <button class="button">Upload resume</button>
        </div>
    </form>
</section>
<section class="card guide-section">
    <h2>Extracted resume review</h2><p>Review the text used for matching. Your document remains private.</p>
    @if (! $hasText) <p>Nothing yet. Upload a resume to see the text used for matching.</p>
    @else <details class="studio-raw"><summary>View extracted text</summary><p class="csharp-resume-text preserve-lines jm-extracted">{{ $text }}</p></details> @endif
    <p><small>The chat assistant does not receive this text. Optional Gemini resume analysis sends masked text only with your consent. Employers receive resume text only when you choose to share it when applying.</small></p>
</section>
@include('partials.resume-preview')
</div><aside class="studio-side"><section class="card guide-section studio-check"><p class="studio-kicker">BEFORE APPLYING</p><h2>Review your career details</h2><p>Confirm only information you actually hold.</p><div class="studio-review-links"><a href="/portal/profile"><strong>Review profile</strong><small>Background and identity →</small></a><a href="/portal/skills"><strong>Review skills &amp; certifications</strong><small>Missing skills and credentials →</small></a><a href="#studio-review"><strong>Check extracted details</strong><small>Private resume review →</small></a></div></section><div id="studio-review">@if ($hasText)@include('partials.resume-review', ['text' => $text, 'variant' => 'studio'])@else<section class="card guide-section"><h2>Automatic resume review</h2><p>Upload a resume to start your private review.</p></section>@endif</div>
@if ($hasText && count(\App\Services\Resume\ResumeReview::certificationCandidates($text)) === 0 && $certifications->isEmpty())
    <section class="card guide-section" aria-labelledby="optional-cert-title">
        <p class="eyebrow">Optional credentials</p>
        <h2 id="optional-cert-title">Do you have any certifications not listed in your resume?</h2>
        <p>No certifications were detected. You can skip this optional step without lowering your profile strength.</p>
        <div class="jm-skill-actions">
            <a class="button outline" href="/portal/skills?addCertification=true#certifications">Yes, add a certification</a>
            <a class="button" href="/portal/recommendations">Skip for now</a>
        </div>
    </section>
@endif
</aside></div></div>
@endsection
