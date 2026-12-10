@extends('layouts.app')
@section('title', 'My workspace')
@section('portal', '1')
@section('content')
@php
    $employer = $authUser->hasRole('Employer');
    $firstName = explode(' ', trim($authUser->full_name))[0] ?: 'there';
    $count = fn ($status) => $applications->where('status', $status)->count();
    $resumeHref = $authUser->hasRole('Alumni') ? '/portal/alumni-resume' : '/portal/resume';
@endphp
<div class="ws17">
<header class="ws17-hero">
    <div>
        <p class="eyebrow">{{ $employer ? 'Hiring workspace' : 'Career workspace' }}</p>
        <h1>Welcome back, <span>{{ $firstName }}</span></h1>
        <p>{{ $employer ? 'Post vacancies, review applicants and keep candidates informed.' : 'Your career hub at WCC. Track your progress, explore new opportunities and take the next step toward your career.' }}</p>
    <div class="ws17-actions">
        @if ($employer)
            @if ($employer_status)
                <span class="status-pill {{ $employer_status['verified'] ? 'ok' : 'wait' }}">{{ $employer_status['verified'] ? '✓ Verified company' : 'Verification pending' }}</span>
            @endif
            <a class="button" href="/portal/manage-jobs#create">Post a vacancy</a>
        @else
            <a class="button" href="/portal/recommendations">See job matches →</a>
        @endif
        <a class="ws17-secondary" href="/getting-started">Go to Getting Started →</a>
    </div>
    </div>
    <div class="ws17-hero-art">@include('partials.career-guide-mascot', ['mood' => 'workspace'])<div class="ws17-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div>
</header>
@if ($error) <p class="csharp-alert" role="alert">{{ $error }}</p> @endif

<nav class="stat-row ws17-stats" aria-label="Activity summary">
    @if ($employer)
        <a href="/portal/manage-jobs"><span class="jm16-stat-icon" aria-hidden="true">{{ jm_icon('briefcase') }}</span><span>Open vacancies</span><span class="ws17-art ws17-case" aria-hidden="true"></span><strong>{{ $jobs->where('is_active', true)->count() }}</strong></a>
        <a href="/portal/applications"><span class="jm16-stat-icon" aria-hidden="true">{{ jm_icon('person') }}</span><span>Applicants</span><span class="ws17-art ws17-document" aria-hidden="true"></span><strong>{{ $applications->count() }}</strong></a>
        <a href="/portal/applications"><span class="jm16-stat-icon" aria-hidden="true">{{ jm_icon('chat') }}</span><span>Interviews</span><span class="ws17-art ws17-calendar" aria-hidden="true"></span><strong>{{ $count('Interview') }}</strong></a>
        <a href="/portal/placements"><span class="jm16-stat-icon" aria-hidden="true">{{ jm_icon('certificate') }}</span><span>Hired</span><span class="ws17-art ws17-award" aria-hidden="true"></span><strong>{{ $count('Hired') }}</strong></a>
    @else
        <a href="/portal/applications"><span class="jm16-stat-icon" aria-hidden="true">{{ jm_icon('briefcase') }}</span><span>Applications</span><span class="ws17-art ws17-document" aria-hidden="true"></span><strong>{{ $applications->count() }}</strong></a>
        <a href="/portal/applications"><span class="jm16-stat-icon" aria-hidden="true">{{ jm_icon('chat') }}</span><span>Interviews</span><span class="ws17-art ws17-calendar" aria-hidden="true"></span><strong>{{ $count('Interview') }}</strong></a>
        <a href="/portal/applications"><span class="jm16-stat-icon" aria-hidden="true">{{ jm_icon('certificate') }}</span><span>Offers</span><span class="ws17-art ws17-award" aria-hidden="true"></span><strong>{{ $count('Offered') + $count('Hired') }}</strong></a>
        <a href="/portal/inbox"><span class="jm16-stat-icon" aria-hidden="true">{{ jm_icon('chat') }}</span><span>Conversations</span><span class="ws17-art ws17-messages" aria-hidden="true"></span><strong>{{ $conversations->count() }}</strong></a>
    @endif
</nav>

<section class="jm-action-grid jm-workspace-actions ws17-tiles" aria-label="Quick actions">
@if ($employer)
<a href="/portal/manage-jobs">{{ jm_icon('briefcase') }}<strong>Manage vacancies</strong><span>Publish and maintain opportunities</span><span class="ws17-cta">Manage jobs →</span><span class="ws17-art ws17-case" aria-hidden="true"></span></a>
<a href="/portal/applications">{{ jm_icon('person') }}<strong>Review applicants</strong><span>Track your recruitment pipeline</span><span class="ws17-cta">Review applicants →</span><span class="ws17-art ws17-document" aria-hidden="true"></span></a>
<a href="/portal/company">{{ jm_icon('team') }}<strong>Company profile</strong><span>Keep organization details current</span><span class="ws17-cta">Edit company →</span><span class="ws17-art ws17-award" aria-hidden="true"></span></a>
@else
<a href="/portal/profile">{{ jm_icon('person') }}<strong>Career profile</strong><span>Update your professional background</span><span class="ws17-cta">Manage profile →</span><span class="ws17-art ws17-document" aria-hidden="true"></span></a>
<a href="{{ $resumeHref }}">{{ jm_icon('certificate') }}<strong>Resume studio</strong><span>Upload and review your resume</span><span class="ws17-cta">Edit resume →</span><span class="ws17-art ws17-document" aria-hidden="true"></span></a>
<a href="/portal/recommendations">{{ jm_icon('target') }}<strong>Explore matches</strong><span>Compare your skills with vacancies</span><span class="ws17-cta">Find matches →</span><span class="ws17-art ws17-case" aria-hidden="true"></span></a>
@endif
<a href="/portal/inbox">{{ jm_icon('chat') }}<strong>Inbox</strong><span>Follow conversations and updates</span><span class="ws17-cta">Open inbox →</span><span class="ws17-art ws17-messages" aria-hidden="true"></span></a>
</section>
<div class="ws17-bottom">
    @if (count($steps) > 0)
        <section class="card guide-section ws17-strength" aria-labelledby="strength-title">
            <div class="workflow-list-heading">
                <h2 id="strength-title">{{ $employer ? 'Hiring setup' : 'Profile strength' }}</h2>
                <strong>{{ $strength }}%</strong>
            </div>
            <div class="strength-meter" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $strength }}" aria-labelledby="strength-title"><span style="width:{{ $strength }}%"></span></div>
            <p>{{ $strength === 100 ? 'Everything is set up. Keep your details current.' : ($employer ? 'Finish these steps so candidates can find and apply to your vacancies.' : 'Complete profiles get more accurate job matches.') }}</p>
            <ol class="next-steps">
                @foreach ($steps as $step)
                    <li class="{{ $step['done'] ? 'done' : '' }}">
                        <span class="step-mark" aria-hidden="true">✓</span>
                        <span class="step-text"><strong>{{ $step['title'] }}</strong><span>{{ $step['detail'] }}</span></span>
                        <span class="sr-only">{{ $step['done'] ? 'Completed' : 'To do' }}</span>
                        @if (! $step['done'] && $step['href']) <a class="button outline" href="{{ $step['href'] }}">{{ $step['action'] }}</a> @endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif
    <section class="ws17-journey card guide-section"><p class="ws17-kicker">FROM GETTING STARTED</p><h2>Continue your journey</h2><p>Keep building your career with step-by-step guidance from Jay-Jay.</p><div class="ws17-journey-art">@include('partials.career-guide-mascot', ['mood' => 'workspace-journey'])</div><a class="ws17-gold" href="/getting-started">Go to Getting Started →</a><a class="ws17-help" href="/portal/assistant">Ask Jay-Jay →</a></section>
    <div class="ws17-rail">
        @if ($ranked->isNotEmpty())
            <section class="card guide-section">
                <div class="workflow-list-heading"><h2>Top matches</h2><a href="/portal/recommendations">See all</a></div>
                <ul class="rail-list">
                    @foreach ($ranked as $r)
                        @php [$bandLabel, $bandCss] = \App\Support\Labels::band($r['match']['score']); @endphp
                        <li>
                            <a href="/portal/recommendations?jobId={{ $r['job']->id }}&amp;courseOnly=false#match-detail"><strong>{{ $r['job']->title }}</strong></a>
                            <span>{{ $r['job']->employer?->company_name }} · {{ $r['job']->location }}</span>
                            <span class="match-score-badge {{ $bandCss }}">{{ number_format($r['match']['score'], 0) }}% match</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
        <section class="card guide-section">
            <h2>Shortcuts</h2>
            <ul class="quick-links">
                @if ($employer)
                    <li><a href="/portal/company">Company profile</a></li>
                    <li><a href="/portal/manage-jobs">Vacancies</a></li>
                    <li><a href="/portal/applications">Review applicants</a></li>
                    <li><a href="/portal/inbox">Inbox</a></li>
                @else
                    <li><a href="/jobs">Browse jobs</a></li>
                    <li><a href="/portal/applications">My applications</a></li>
                    <li><a href="{{ $resumeHref }}">Update resume</a></li>
                    <li><a href="/portal/skills">Review skills</a></li>
                    <li><a href="/portal/inbox">Inbox</a></li>
                    <li><a href="/portal/contact-placement">Contact the Placement Office</a></li>
                @endif
            </ul>
        </section>
        <section class="card guide-section">
            <h2>Need a hand?</h2>
            <p>Watch the short guides, or ask the AI assistant to help you prepare.</p>
            <div class="page-actions">
                <a class="button outline" href="/getting-started">Getting started</a>
                <a class="button outline" href="/portal/assistant">AI assistant</a>
            </div>
        </section>
    </div>
</div>
</div>
@endsection
