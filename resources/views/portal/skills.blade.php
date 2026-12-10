@extends('layouts.app')
@section('title', 'Skills & Certifications')
@section('portal', '1')
@section('content')
@php
    $resumeText = trim((string) $student?->resume_text) === '' ? $draft : $student->resume_text;
    $saved = $certifications->map(fn ($c) => mb_strtolower(trim($c->name)))->all();
    $detected = array_slice(array_values(array_filter(\App\Services\Resume\ResumeReview::certificationCandidates($resumeText), fn ($l) => ! in_array(mb_strtolower(trim($l)), $saved, true))), 0, 12);
    $manual = strcasecmp((string) request('addCertification'), 'true') === 0;
    $showForm = $student && (count($detected) > 0 || $manual);
    $disabled = $skills->isEmpty() || ! $student;
@endphp
<div class="skills23">
<header class="page-head jm16-head jm16-skills jm54-banner"><div class="jm54-copy"><div><p class="eyebrow">My career</p><h1>Skills &amp; certifications</h1><p>Skills and certifications count toward job matches and appear on your profile.</p></div><div class="page-actions"><a class="button outline" href="/skills">Browse all skills</a></div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>@if ($error) <p class="csharp-alert">{{ $error }}</p> @endif
<div class="csharp-two-col jm-skills-grid">
<section class="card guide-section">
<h2>Add a skill</h2>@if (! $student)<p class="csharp-alert">Choose your <a href="/portal/profile/edit">career program</a> or upload your resume to start recording skills and certifications.</p>@endif @if ($skills->isEmpty() && ! $error) <div class="jm-skill-notice"><div><strong>Skills catalog is currently empty</strong><p>There are no skills to choose from yet. The Placement Office can add starter skills for all WCC programs.</p><a class="button outline" href="/portal/contact-placement?topic=skills">Request starter skills</a></div><div class="jm-skill-mascot">{{ jm_robot() }}</div></div> @endif
<form action="/portal/skills" method="post">@csrf<label>Skill<select name="skillId" data-native-control required @disabled($disabled)>
<option value="">{{ $skills->isNotEmpty() ? 'Choose a skill' : 'No skills available' }}</option>@foreach ($skills->groupBy('category')->sortKeys() as $category => $entries) <optgroup label="{{ $category }}">@foreach ($entries as $entry) <option value="{{ $entry->id }}">{{ $entry->name }}</option> @endforeach</optgroup> @endforeach</select>
</label>
<div class="csharp-form-grid"><label>Proficiency<select name="proficiencyLevel" data-native-control required>
<option value="1">1 · Beginner</option>
<option value="2">2 · Developing</option>
<option value="3">3 · Intermediate</option>
<option value="4">4 · Advanced</option>
<option value="5">5 · Expert</option>
</select>
</label>
<label>Years of experience<input type="number" name="yearsOfExperience" min="0" max="50" placeholder="e.g. 0, 1, 2"></label></div>
<div class="jm-skill-actions"><button class="button" @disabled($disabled)>Add skill</button><a href="/portal/contact-placement">Contact Placement Office</a></div>
</form>
</section>
<section class="card guide-section">
<div class="jm-skill-heading"><h2>Skills on your profile</h2><span class="workflow-chip">{{ $student_skills->count() }} skills</span></div>
@if ($student_skills->isNotEmpty())
<div class="skills23-chips">@foreach ($student_skills->take(9) as $item) <span>{{ $item->skill->name ?? 'Recorded skill' }}</span> @endforeach
@if ($student_skills->count() > 9) <span>+{{ $student_skills->count() - 9 }} more</span> @endif</div>
<details class="skills23-manage"><summary>Manage skills ({{ $student_skills->count() }})</summary>
@foreach ($student_skills as $entry) <div class="csharp-record">
<strong>{{ $entry->skill->name ?? 'Recorded skill' }}</strong>
<span>Level {{ $entry->proficiency_level }} · {{ $entry->years_of_experience ?? 0 }} years experience</span>
<details><summary>Update skill</summary><form method="post" action="/portal/skills/{{ $entry->id }}/edit">@csrf<label>Proficiency<input type="number" name="proficiencyLevel" value="{{ $entry->proficiency_level }}" min="1" max="5" required></label><label>Experience in years<input type="number" name="yearsOfExperience" value="{{ $entry->years_of_experience }}" min="0" max="50"></label><button class="button outline">Save skill</button></form></details><form method="post" action="/portal/skills/{{ $entry->id }}/remove">@csrf<button class="button outline" data-confirm-action="Remove this recorded skill?">Remove</button></form>
</div> @endforeach
</details>
@else <div class="jm-skill-empty"><div class="jm-skill-mascot">{{ jm_robot() }}</div><h3>No skills added yet</h3><p>Your skills will appear here once you add them. Build your profile to get more relevant job recommendations.</p></div> @endif</section>
</div>
@if (trim((string) $resumeText) !== '')
    @php $resumeSkillLines = \App\Services\Resume\ResumeReview::extract($resumeText)['Skills']; @endphp
    @if (count($resumeSkillLines) > 0)<section class="card guide-section"><p class="eyebrow">Private resume review</p><h2>Skills detected in your resume</h2><p>These original skill lines are available even if the shared catalog does not contain them. Confirm accuracy before adding new skill names to the catalog.</p><div class="skills23-detected">@foreach ($resumeSkillLines as $skillLine)
    @php $sep = mb_strpos($skillLine, ':'); $split = $sep !== false && $sep > 0 && $sep < 65; @endphp
    <div class="skills23-group"><strong>{{ $split ? mb_substr($skillLine, 0, $sep) : 'Detected skill' }}</strong><p>{{ $split ? trim(mb_substr($skillLine, $sep + 1)) : $skillLine }}</p></div>
@endforeach</div><a class="button outline" href="/portal/resume">Review or re-upload resume</a></section>@endif
@endif

<section class="card guide-section skills23-cert" id="certifications">
@if ($showForm)
<p class="eyebrow">Optional credentials</p><h2>Add a certification</h2>
@if (count($detected) > 0)<p>Certification or training details were detected in your resume. Choose a suggested name and confirm the issuer and dates before saving.</p><div class="jm-cert-suggestions">@foreach ($detected as $line)@if (mb_strlen($line) <= 100)<button type="button" class="button outline" data-jm-cert-name="{{ $line }}">{{ $line }}</button>@else<p>{{ $line }}</p>@endif @endforeach</div>@endif
<p>Only add credentials you actually hold. You may skip this step.</p>
<form action="/portal/certifications" method="post">@csrf<div class="csharp-form-grid">
<label>Certification name<input id="jm-cert-name" name="Name" maxlength="100" value="{{ old('Name', count($detected) === 1 && mb_strlen($detected[0]) <= 100 ? $detected[0] : '') }}" required></label>
<label>Issuing authority<input name="IssuingAuthority" maxlength="100" value="{{ old('IssuingAuthority') }}" required></label>
<label>Issued date<input type="date" name="DateIssued" value="{{ old('DateIssued') }}" required></label>
<label>Expiry date (optional)<input type="date" name="ExpiryDate" value="{{ old('ExpiryDate') }}"></label>
<label>Verification URL (optional)<input type="url" name="VerificationUrl" maxlength="500" value="{{ old('VerificationUrl') }}"></label>
<label>Credential ID (optional)<input name="CredentialId" maxlength="50" value="{{ old('CredentialId') }}"></label>
</div>
<button class="button">Add certification</button>
</form>
@elseif ($student)
<div class="skills23-cert-copy"><p class="eyebrow">Optional credentials</p><h2>Certifications</h2>
<p>{{ trim((string) $resumeText) === '' ? 'Upload your resume to check for certifications, or add one later.' : 'No new certification details detected in your resume. You can continue without adding any.' }}</p>
</div><a class="button outline" href="/portal/skills?addCertification=true#certifications">Add a certification manually</a>
@else <p>Upload your resume or choose a career program before adding credentials.</p> @endif
<div class="jm-skill-actions"><a class="button" href="/portal/recommendations">Continue to job matches</a></div>
</section>
@if ($certifications->isNotEmpty())<section class="card guide-section">
<h2>Your certifications</h2>@foreach ($certifications as $cert) <div class="csharp-record">
<strong>{{ $cert->name }}</strong><span class="status-pill wait">Self-reported · issuer verification required</span>
<span>{{ $cert->issuing_authority }} · {{ $cert->date_issued?->format('M j, Y') }}</span><form method="post" action="/portal/certifications/{{ $cert->id }}/remove">@csrf<button class="button outline" data-confirm-action="Remove this certification?">Remove</button></form>
</div> @endforeach</section>@endif
@if ($showForm || $certifications->isNotEmpty())<section class="card guide-section"><p class="eyebrow">Credential integrity</p><h2>Review your certification with Jay-Jay</h2><p>AI can identify missing details and suggest issuer checks; it cannot authenticate a credential. Do not share private IDs or documents in chat. For official confirmation, contact the Placement Office.</p><a class="button outline" href="/portal/assistant">Ask Jay-Jay</a> <a class="button outline" href="/portal/contact-placement">Request human assistance</a></section>@endif
</div>
@endsection
