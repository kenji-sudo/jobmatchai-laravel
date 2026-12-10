@extends('layouts.app')
@section('title', $own ? 'Profile' : 'Applicant profile')
@section('portal', '1')
@section('content')
@php
    $p = $profile;
    $student = ($p['role'] ?? null) === 'Student' || ($p === null && $authUser->hasRole('Student'));
    $editProfile = $student ? '/portal/profile/edit' : '/portal/alumni';
    $hasPhoto = $own && app(\App\Services\PrivateFiles::class)->hasPhoto($authUser->id);
    $programLabel = fn ($program) => \App\Support\AcademicPrograms::knownCode($program) ? \App\Support\AcademicPrograms::label(\App\Support\AcademicPrograms::knownCode($program)) : $program;
    $fmt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('M Y') : '';
    $years = fn ($s) => ($s->years ?? 0) > 0 ? ' · '.$s->years.' yr'.($s->years == 1 ? '' : 's') : '';
@endphp
@if ($p === null)
    @if (! $student && $own)
        <link rel="stylesheet" href="{{ jm_asset('/css/jobmatch-alumni-52.css') }}"><div class="al52"><header class="al52-hero jm54-banner"><div class="jm54-copy"><div><p class="al52-kicker">WCC · ALUMNI CAREER CENTER</p><h1>Build your alumni profile</h1><p>Showcase your qualifications, work experience and next career goals.</p></div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>
        <div class="al52-grid"><section class="card guide-section"><p class="al52-kicker">GET STARTED</p><h2>Your career story begins here.</h2><p>Add your degree and graduation year, or scan your resume to get suggested details.</p><div class="al52-actions"><a class="button" href="/portal/alumni">Add your details</a><a class="button outline" href="/portal/alumni-resume">Upload resume</a></div></section><aside class="card guide-section"><h2>Your next steps</h2><p>01 · Upload your resume</p><p>02 · Confirm education and background</p><p>03 · Add employment history</p><a href="/portal/employment">Manage experience →</a></aside></div>
        @if ($resumeText)<div class="studio22">@include('partials.resume-review', ['text' => $resumeText, 'variant' => 'studio'])</div>@endif
        </div>
    @else
        <header class="page-head jm16-head jm16-profile jm54-banner"><div class="jm54-copy"><div><p class="eyebrow">My career</p><h1>Profile</h1><p>Your profile is what employers see when you apply.</p></div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>
        <section class="card guide-section jobs-empty">
            <h2>Set up your profile</h2>
            <p>Choose your course or upload your resume to build your career profile.</p>
            <a class="button" href="{{ $editProfile }}">Add your details</a> <a class="button outline" href="{{ $student ? '/portal/resume' : '/portal/alumni-resume' }}">Upload resume</a>
        </section>
        @if ($own && $resumeText)@include('partials.resume-review', ['text' => $resumeText, 'variant' => 'plain'])@endif
    @endif
@else
@if (! $student && $own)<link rel="stylesheet" href="{{ jm_asset('/css/jobmatch-alumni-52.css') }}"><div class="al52 al52-profile-banner"><header class="al52-hero jm54-banner"><div class="jm54-copy"><div><p class="al52-kicker">WCC · ALUMNI CAREER CENTER</p><h1>Your alumni career profile</h1><p>Your experience, accomplishments and next opportunities.</p></div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header></div>@endif
@if ($student && $own)<header class="jm54-banner"><div class="jm54-copy"><p class="eyebrow">WCC · CAREER PROFILE</p><h2 class="jm54-title">Your story. Your next opportunity.</h2><p>Build a profile that reflects your potential.</p></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>@endif
<div class="pf19 pf21">
<div class="profile-layout">
    <div class="profile-main">
        @if (! $own) <a class="back-link" href="/portal/applications">← Applicants</a> @endif
        <section class="card profile-top" aria-labelledby="profile-name">
            <div class="profile-identity">
                <span class="profile-avatar-lg">
                    @if ($hasPhoto) <img src="/portal/profile-photo/image" alt="" width="112" height="112"> @else {{ \App\Support\Labels::initials($p['full_name']) }} @endif
                </span>
                <div class="profile-identity-text">
                    <h1 id="profile-name">{{ $p['full_name'] }}</h1><div class="pf20-badges"><span class="jm-role-badge jm-role-{{ strtolower($p['role']) }}">{{ jm_icon($student ? 'graduation' : 'certificate') }} {{ $p['role'] }}</span>@include('partials.verify-badge', ['status' => $p['academic_status']])</div>
                    @if ($student)<p class="profile-headline">Student · World Citi Colleges</p>@elseif (trim((string) $p['headline']) !== '')<p class="profile-headline">{{ $p['headline'] }}</p>@endif
                    <p class="post-sub">{{ trim((string) $p['program']) === '' ? 'Program not added' : $programLabel($p['program']) }}{{ ! $student && $p['graduation_year'] ? ' · Class of '.$p['graduation_year'] : '' }}</p>
                </div>
                @if ($own)
                    <div class="page-actions">
                        <a class="button" href="{{ $editProfile }}">Edit profile</a>
                        <a class="button outline" href="/portal/profile-photo">{{ $hasPhoto ? 'Change photo' : 'Add photo' }}</a>
                    </div>
                @endif
                <div class="pf21-art" aria-hidden="true">@include('partials.career-guide-mascot', ['mood' => 'profile'])</div>
            </div>
        </section>

        @if (! $own && count($p['applications']) > 0)
            <section class="card guide-section">
                <h2>Applied to your vacancies</h2>
                <ul class="profile-list">
                    @foreach ($p['applications'] as $application)
                        <li><div><strong>{{ $application->job_title }}</strong><span class="post-sub">Applied {{ \App\Support\Labels::ago($application->created_at) }}</span></div><span class="status-pill {{ in_array($application->status, ['Hired', 'Offered']) ? 'ok' : 'wait' }}">{{ $application->status }}</span></li>
                    @endforeach
                </ul>
                <a href="/portal/applications">Review on the Applicants page →</a>
            </section>
        @endif

        @if (! $student)
            <section class="card guide-section">
                <div class="workflow-list-heading"><h2>About</h2>@if ($own) <a class="button outline" href="/portal/alumni" aria-label="Edit about">Edit</a> @endif</div>
                @if (trim((string) $p['summary']) === '') <p>{{ $own ? 'Add a short summary of your strengths, tools and experience.' : 'No summary added.' }}</p>
                @else <p class="preserve-lines">{{ $p['summary'] }}</p> @endif
            </section>
            <section class="card guide-section">
                <div class="workflow-list-heading"><h2>Experience</h2>@if ($own) <a class="button outline" href="/portal/employment">{{ count($p['experience']) === 0 ? 'Add' : 'Edit' }}</a> @endif</div>
                @if (count($p['experience']) === 0) <p>{{ $own ? 'Add your work history. Dated records count as experience in job matches.' : 'No experience added.' }}</p> @endif
                <ul class="profile-timeline">
                    @foreach ($p['experience'] as $job)
                        <li>
                            <span class="job-logo" aria-hidden="true">{{ \App\Support\Labels::initials($job->company) }}</span>
                            <div>
                                <strong>{{ $job->position }}</strong>
                                <span>{{ $job->company }}</span>
                                <span class="post-sub">{{ $fmt($job->start) }} – {{ $job->current || ! $job->end ? 'Present' : $fmt($job->end) }}</span>
                                @if (trim((string) $job->responsibilities) !== '') <p class="preserve-lines">{{ $job->responsibilities }}</p> @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="card guide-section pf21-summary pf21-education">
            <div class="workflow-list-heading"><h2><span class="pf19-section-icon">{{ jm_icon('graduation') }}</span>Education</h2>@if ($own) <a class="button outline" href="{{ $editProfile }}">Review</a> @endif</div>
            <ul class="profile-timeline">
                <li>
                    <span class="job-logo office" aria-hidden="true">WCC</span>
                    <div>
                        <strong>World Citi Colleges, Quezon City</strong>
                        <span>{{ trim((string) $p['program']) === '' ? 'Program not added' : $programLabel($p['program']) }}</span>
                        @if (! $student && $p['graduation_year'])<span class="post-sub">Graduated {{ $p['graduation_year'] }}</span>@endif
                        @if ($own && $student)<span class="post-sub">Course information is self-reported unless confirmed by school records.</span>@endif
                    </div>
                </li>
            </ul>
        </section>

        <section class="card guide-section pf21-summary pf21-skills">
            <div class="workflow-list-heading"><h2><span class="pf19-section-icon">{{ jm_icon('layers') }}</span>Skills <small class="pf19-count">{{ count($p['skills']) }}</small></h2>@if ($own && $student) <a class="button outline" href="/portal/skills">{{ count($p['skills']) === 0 ? 'Add' : 'Manage' }}</a> @endif</div>
            @if (count($p['skills']) === 0) <p>{{ $own ? ($student ? 'Add skills, or upload your resume to find them automatically.' : 'Skills named in your summary or resume appear here.') : 'No skills recorded.' }}</p>
            @else
                <ul class="job-skill-tags profile-skills">
                    @foreach (array_slice($p['skills'], 0, 8) as $skill)<li>{{ $skill->name }}{{ $years($skill) }}</li>@endforeach
                </ul>
                @if (count($p['skills']) > 8)
                    <details class="pf21-more"><summary>+{{ count($p['skills']) - 8 }} more skills</summary><ul class="job-skill-tags profile-skills">@foreach (array_slice($p['skills'], 8) as $skill)<li>{{ $skill->name }}{{ $years($skill) }}</li>@endforeach</ul></details>
                @endif
                @if (! $student && $own) <p class="post-sub">Alumni skills come from your <a href="/portal/alumni">summary</a> and <a href="/portal/alumni-resume">resume</a>.</p> @endif
            @endif
        </section>

        @if ($student && count($p['certifications']) > 0)
            <section class="card guide-section">
                <div class="workflow-list-heading"><h2>Licenses &amp; certifications</h2>@if ($own) <a class="button outline" href="/portal/skills#certifications">Manage</a> @endif</div>
                <ul class="profile-timeline">
                    @foreach ($p['certifications'] as $cert)
                        <li>
                            <span class="job-logo" aria-hidden="true">{{ \App\Support\Labels::initials($cert->issuer) }}</span>
                            <div>
                                <strong>{{ $cert->name }}</strong>
                                <span>{{ $cert->issuer }}</span>
                                <span class="post-sub">Issued {{ $fmt($cert->issued) }}@if ($cert->expires) · {{ \Illuminate\Support\Carbon::parse($cert->expires)->isPast() ? 'Expired' : 'Expires' }} {{ $fmt($cert->expires) }}@endif</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="card guide-section pf21-summary">
            <div class="workflow-list-heading"><h2>Portfolio</h2>@if ($own) <a class="button outline" href="/portal/portfolio">Manage</a> @endif</div>
            @if ($portfolio->isEmpty()) <p>{{ $own ? 'Add projects, your capstone or awards to your portfolio.' : 'No portfolio entries.' }}</p>
            @else
                @if ($portfolio->contains(fn ($i) => $i->masked)) <p class="jm-hint">Personal details are hidden and links are shown only after you shortlist this candidate.</p> @endif
                <ul class="jm-portfolio-list">
                @foreach ($portfolio as $item)
                    <li class="jm-portfolio-item"><div>
                        <span class="jm-portfolio-type">{{ $item->item_type }}{{ $item->year ? ' · '.$item->year : '' }}</span>
                        <h3>{{ $item->title }}</h3>
                        @if (trim((string) $item->description) !== '') <p class="preserve-lines">{{ $item->description }}</p> @endif
                        @if (! $item->masked && $item->link_url && \App\Services\Career\ExternalJobs::safeUrl($item->link_url)) <a href="{{ $item->link_url }}" target="_blank" rel="noopener noreferrer nofollow">{{ $item->link_url }}</a> @endif
                    </div></li>
                @endforeach
                </ul>
            @endif
        </section>

        <section class="card guide-section pf21-summary pf21-resume">
            <div class="workflow-list-heading"><h2><span class="pf19-section-icon">{{ jm_icon('certificate') }}</span>Resume</h2>@if ($own) <a class="button outline" href="{{ $student ? '/portal/resume' : '/portal/alumni-resume' }}">{{ $p['has_resume'] ? 'Replace' : 'Upload' }}</a> @endif</div>
            @if ($own) <p>{{ $p['has_resume'] ? 'Your resume is uploaded. Employers see its text only if you choose to share it when applying.' : 'Upload a resume to add its skills to your profile.' }}</p>
            @else <p>The candidate's resume text appears on the Applicants page only if they chose to share it with their application.</p> @endif
        </section>
    </div>

    @if ($own)
        <aside class="profile-rail">
            <section class="card guide-section">
                <p class="pf19-label">PRIVACY &amp; TRUST</p><h2>Who sees your profile</h2>
                <p>Only you, and employers whose vacancies you apply to. Private registrar records are not displayed here, and the Placement Office does not browse candidate profiles.</p>
            </section>
            <section class="card guide-section">
                <p class="pf19-label">YOUR CAREER JOURNEY</p><h2>Profile strength</h2>
                <ul class="pf21-checks"><li>{{ trim((string) $p['program']) === '' ? '○' : '✓' }} Career program</li><li>{{ count($p['skills']) >= 3 ? '✓' : '○' }} Skills recorded ({{ count($p['skills']) }})</li><li>{{ $p['has_resume'] ? '✓' : '○' }} Resume uploaded</li></ul><p class="post-sub">See your full progress in Workspace.</p>
                <a class="button outline" href="/dashboard">View checklist</a>
            </section>
            <section class="card guide-section pf19-guide">
                <span class="pf19-section-icon" aria-hidden="true">✦</span>
                <p class="pf19-label">A LITTLE HELP FROM JAY-JAY</p>
                <h2>Make your profile shine.</h2>
                <p>Review your resume, add relevant skills and keep your career details up to date.</p>
                <a class="button pf19-gold" href="/getting-started">Explore the career guide</a>
                <a class="pf19-help-link" href="/portal/assistant">Ask Jay-Jay →</a>
            </section>
        </aside>
    @endif
</div>
@if ($own && $resumeText) @include('partials.resume-review', ['text' => $resumeText, 'variant' => 'profile']) @endif
</div>
@endif
@endsection
