@extends('layouts.app')
@section('title', 'Job matches')
@section('portal', '1')
@section('content')
@php
    $alumniRole = $authUser->hasRole('Alumni');
    $scored = $ranked->filter(fn ($r) => $r['match']['has_criteria'])->values();
    $unscored = $ranked->reject(fn ($r) => $r['match']['has_criteria'])->values();
    $pct = fn ($s) => number_format($s, 0, '.', '');
    $selectedId = $selected['job']->id ?? null;
@endphp
<div class="matches24">
<header class="page-head jm16-head jm16-matches jm54-banner"><div class="jm54-copy"><div>
        <p class="eyebrow">My career</p>
        <h1>Job matches</h1>
        <p>Every open WCC vacancy, ranked by how well your profile meets its required skills, program, certifications and experience. All courses are welcome; matching does not exclude cross-industry opportunities.</p>
    </div>
    @if ($student || $alumni)
        <div class="page-actions">
            <a class="button outline" href="{{ $alumniRole ? '/portal/alumni-resume' : '/portal/resume' }}">Update resume</a>
            <a class="button outline" href="{{ $alumniRole ? '/portal/employment' : '/portal/skills' }}">{{ $alumniRole ? 'Employment history' : 'Edit skills' }}</a>
        </div>
    @endif</div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>
<section id="match-filters" class="card guide-section jm-career-filter"><h2>Find opportunities for your career</h2><p>Your registered program is selected by default when available. Switch to all programs to explore opportunities across industries. OJT is listed under Internship; confirm school requirements before applying.</p><form method="get" action="/portal/recommendations"><label>Employment type <select name="type"><option value="">All types</option>@foreach (\App\Models\JobPosting::TYPES as $kind => $kindLabel) <option value="{{ $kind }}" @selected($match_type === $kind)>{{ $kindLabel }}</option> @endforeach</select></label><label>Career program <select name="courseOnly"><option value="true" @selected($course_only)>My registered program</option><option value="false" @selected(! $course_only)>All programs</option></select></label><button class="button">Find matches</button> <a href="/portal/recommendations?courseOnly=false">Show all programs</a></form></section>
@if ($error) <p class="csharp-alert">{{ $error }}</p> @endif

@if (! $student && ! $alumni)
    <section class="card guide-section jobs-empty">
        <h2>Set up your profile first</h2>
        <p>Your program, skills and experience are what we match against each vacancy.</p>
        <a class="button" href="{{ $alumniRole ? '/portal/alumni' : '/portal/profile/edit' }}">Add your details</a>
    </section>
@elseif ($ranked->isEmpty())
    <section class="match24-empty" aria-labelledby="match24-title">
        <div class="match24-art" aria-hidden="true">
            <div class="match24-paper"><span></span><span></span><span></span></div>
            @include('partials.career-guide-mascot', ['mood' => 'empty'])
            <div class="match24-lens"></div>
        </div>
        <div class="match24-content">
            <p class="match24-kicker">✦ YOUR NEXT OPPORTUNITY</p>
            <h2 id="match24-title">No vacancies match these criteria</h2>
            <p>Let's explore your next steps while you wait for approved vacancies. Try broader filters or review your career profile.</p>
            <div class="match24-tips">
                <a href="#match-filters"><span class="match24-icon">{{ jm_icon('briefcase') }}</span><strong>Adjust your filters</strong><small>Try other job types or all programs.</small></a>
                <a href="{{ $alumniRole ? '/portal/alumni' : '/portal/profile' }}"><span class="match24-icon">{{ jm_icon('user') }}</span><strong>Update your profile</strong><small>Review your skills and background.</small></a>
                <a href="/feed"><span class="match24-icon">{{ jm_icon('briefcase') }}</span><strong>Stay informed</strong><small>Check employer and Placement Office updates.</small></a>
            </div>
            <div class="match24-actions"><a class="button" href="/jobs">Browse all jobs</a><a class="button outline" href="{{ $alumniRole ? '/portal/alumni' : '/portal/profile' }}">Update my profile</a><a class="button outline" href="/feed">Open the feed</a></div>
        </div>
    </section>
@else
    @php $strongCount = $scored->filter(fn ($r) => $r['match']['score'] >= 70)->count(); @endphp
    <div class="jobs-toolbar">
        <p role="status"><strong>{{ $scored->count() }}</strong> scored {{ $scored->count() === 1 ? 'vacancy' : 'vacancies' }}{{ $strongCount > 0 ? ' · '.$strongCount.' strong '.($strongCount === 1 ? 'match' : 'matches') : '' }}</p>
    </div>
    <div class="jobs-layout match-layout">
        <ol class="jobs-list match-list" aria-label="Vacancies ranked by match">
            @foreach ($scored->concat($unscored) as $item)
                @php
                    $job = $item['job']; $match = $item['match'];
                    [$bandLabel, $bandCss] = \App\Support\Labels::band($match['score']);
                    $isSelected = $job->id === $selectedId;
                    $company = $job->employer?->company_name ?? '';
                    $closes = \App\Support\Labels::closes($job->deadline);
                @endphp
                <li class="job-item match-item {{ $isSelected ? 'is-selected' : '' }}" id="match-{{ $job->id }}">
                    @if ($match['has_criteria'])
                        <span class="match-score {{ $bandCss }}" aria-hidden="true"><strong>{{ $pct($match['score']) }}%</strong></span>
                    @else
                        <span class="match-score none" aria-hidden="true"><strong>–</strong></span>
                    @endif
                    <div class="job-item-body">
                        <h3><a class="job-item-link" href="/portal/recommendations?jobId={{ $job->id }}&amp;type={{ $match_type }}&amp;courseOnly={{ $course_only ? 'true' : 'false' }}#match-detail" @if ($isSelected) aria-current="true" @endif>{{ $job->title }}<span class="sr-only">, {{ $match['has_criteria'] ? $pct($match['score']).' percent, '.$bandLabel : 'not scored' }}</span></a></h3>
                        <p class="job-company">{{ $company }} <span class="jm-company-trust">{{ str_starts_with($company, '[DEMO] ') || \App\Services\Career\ExternalJobs::fictional($job->description) ? 'Demo approval · fictional' : '✓ WCC reviewed employer' }}</span></p>
                        <p class="job-meta">{{ $job->location }} · {{ $job->typeLabel() }}{{ $closes ? ' · '.$closes : '' }}</p>
                        @if ($match['has_criteria'])
                            <p class="job-foot"><span class="match-band {{ $bandCss }}">{{ $bandLabel }}</span>
                                @if (count($match['weaknesses']) > 0) <span>Missing: {{ implode(', ', array_slice($match['weaknesses'], 0, 3)) }}{{ count($match['weaknesses']) > 3 ? '…' : '' }}</span>
                                @elseif (count($match['strengths']) > 0) <span>All required skills ✓</span> @endif
                            </p>
                        @else
                            <p class="job-foot"><span>Not scored: this vacancy lists no matching criteria</span></p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>

        @if ($selected)
            @php $pick = $selected['job']; $result = $selected['match']; @endphp
            <section class="card jobs-panel match-panel" id="match-detail" aria-labelledby="match-title">
                <p class="eyebrow">How you match</p>
                <h2 id="match-title">{{ $pick->title }}</h2>
                <p class="job-meta">{{ $pick->employer?->company_name }} · {{ $pick->location }} · {{ \App\Support\Labels::posted($pick->posted_date) }}</p>
                @if ($result['has_criteria'])
                    @php [$bandLabel, $bandCss] = \App\Support\Labels::band($result['score']); @endphp
                    <div class="match-hero">
                        <span class="match-score large {{ $bandCss }}"><strong>{{ $pct($result['score']) }}%</strong></span>
                        <div><strong class="match-band {{ $bandCss }}">{{ $bandLabel }}</strong><p>{{ $result['summary'] }}</p></div>
                    </div>
                    <h3>Score breakdown</h3>
                    @include('partials.match-breakdown', ['result' => $result])
                    <h3>Matched skills</h3>
                    @if (count($result['strengths']) === 0) <p>None yet</p>
                    @else <ul class="skill-tags matched">@foreach ($result['strengths'] as $skill) <li>{{ $skill }}</li> @endforeach</ul> @endif
                    <h3>Skill gaps</h3>
                    @if (count($result['weaknesses']) === 0) <p>None. You have every required skill.</p>
                    @else
                        <ul class="skill-tags missing">@foreach ($result['weaknesses'] as $skill) <li>{{ $skill }}</li> @endforeach</ul>
                        <p class="post-sub">Have one of these? {{ $alumniRole ? 'Mention it in your profile summary or resume.' : 'Add it on your Skills page.' }} Learning one also raises your score for every vacancy that asks for it.</p>
                    @endif
                @else
                    <p>{{ $result['summary'] }}</p>
                @endif
                <div class="job-actions">
                    <a class="button" href="/jobs/{{ $pick->id }}#apply">View and apply</a>
                    @if (count($result['weaknesses']) > 0 && ! $alumniRole) <a class="button outline" href="/portal/skills">Add skills</a> @endif
                </div>
            </section>
        @endif
    </div>
@endif

@if ($student || $alumni)
    @include('partials.career-examples', ['examples' => \App\Services\Career\CareerExamples::search($course_only ? ($student?->program ?? $alumni?->program) : null, $match_type)])
@endif
</div>
@endsection
