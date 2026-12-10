@extends('layouts.app')
@section('title', 'Jobs')
@php
    use App\Support\Labels;
    use App\Support\AcademicPrograms;
    $filtered = trim($m->query) !== '' || trim($m->where) !== '' || ! empty($m->filter) || $m->programFilter !== null;
    $quickTypes = ['FullTime', 'PartTime', 'Internship'];
    $count = $m->board->count();
@endphp
@section('content')
<section class="page-container jobs-page jobs28 jobs29">
    <header class="jobs-head j28-head">
        <div class="j28-hero jm54-banner"><div class="jm54-copy"><div class="j28-intro"><p class="j28-kicker">WCC · JOBMATCHAI · JOBS</p><h1>Discover your next opportunity.</h1><p>Browse WCC vacancies, external openings and career paths that fit your skills and academic program.</p><div class="j29-actions"><a href="#j28-search" class="j28-cta">Find jobs</a><a href="/portal/recommendations" class="j29-outline">Explore job matches</a></div></div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></div>
        <div class="j28-summary" aria-label="Opportunity overview">
            <div><span class="j29-stat-icon">{{ jm_icon('briefcase') }}</span><strong>{{ $m->error === null ? $count : '—' }}</strong><small>WCC vacancies</small></div>
            <div><span class="j29-stat-icon">{{ jm_icon('briefcase') }}</span><strong>{{ count($examples) }}</strong><small>Career examples</small></div>
            <div><span class="j29-stat-icon">{{ jm_icon('briefcase') }}</span><strong>{{ count(array_filter($examples, fn ($x) => $x['type'] === 'Internship')) }}</strong><small>OJT career examples</small></div>
            <div><span class="j29-stat-icon">{{ jm_icon('briefcase') }}</span><strong>{{ $m->programFilter === null && $m->external !== null && $m->external['error'] === null ? count($m->external['jobs']) : '—' }}</strong><small>External openings</small></div>
        </div>
        <div class="j28-searchbox" id="j28-search"><p class="j28-kicker">PERSONALIZE YOUR SEARCH</p><h2>Find jobs that fit you</h2><p>Browse WCC-reviewed vacancies, external listings and clearly labeled career examples.</p>
        @if ($m->programFilter !== null)
            <p>Showing opportunities for {{ AcademicPrograms::label($m->programFilter) }}. <a href="/jobs?program=all">Explore all programs</a> to see cross-course vacancies and match scores.</p>
        @endif
        <form class="jobs-search j28-form" role="search" method="get" action="/jobs">
            <label><span>What</span><input name="q" value="{{ $m->query }}" placeholder="Job title, skill or company" autocomplete="off"></label>
            <label><span>Where</span><input name="where" value="{{ $m->where }}" placeholder="City or Remote" autocomplete="off"></label>
            <label><span>Job type</span><select name="type"><option value="">Any type</option>@foreach (Labels::TYPES as $type => $label)<option value="{{ $type }}" @selected($m->filter === $type)>{{ $label }}</option>@endforeach</select></label>
            <label><span>Accepted course</span><select name="program"><option value="all" @selected($m->programFilter === null)>All programs</option>@foreach (AcademicPrograms::ALL as $code => $name)<option value="{{ $code }}" @selected($m->programFilter === $code)>{{ $name }}</option>@endforeach</select></label>
            @if ($m->sort !== 'newest')<input type="hidden" name="sort" value="{{ $m->sort }}">@endif
            <button class="button">Search</button>
        </form>
        <nav class="filter-chips" aria-label="Quick filters">
            @foreach ($quickTypes as $type)
                @php($active = $m->filter === $type)
                <a href="/jobs?type={{ $active ? '' : $type }}{{ trim($m->query) === '' ? '' : '&q='.rawurlencode($m->query) }}&program={{ rawurlencode($m->programFilter ?? 'all') }}&where={{ rawurlencode($m->where) }}&sort={{ rawurlencode($m->sort) }}" aria-pressed="{{ $active ? 'true' : 'false' }}">{{ Labels::type($type) }}</a>
            @endforeach
            <a href="/jobs?where=Remote&amp;program={{ $m->programFilter ?? 'all' }}&amp;q={{ rawurlencode($m->query) }}&amp;type={{ rawurlencode($m->filter ?? '') }}&amp;sort={{ rawurlencode($m->sort) }}" aria-pressed="{{ strcasecmp($m->where, 'Remote') === 0 ? 'true' : 'false' }}">Remote</a>
        </nav>
    </div>
</header>

    @if ($m->error)<p class="csharp-alert" role="alert">{{ $m->error }}</p>@endif

    @if ($count === 0 && count($examples) > 0)
        <p role="status"><strong>{{ count($examples) }}</strong> matching career examples · {{ $m->error === null ? 'No matching verified WCC vacancies.' : 'WCC vacancy availability could not be checked.' }} <a href="/jobs?program=all">Clear filters</a></p>
        @include('partials.career-examples', ['examples' => $examples])
    @endif
    @if ($count > 0 || count($examples) === 0)
    <div class="jobs-toolbar">
        <p role="status"><strong>{{ $count }}</strong> WCC {{ $count === 1 ? 'vacancy' : 'vacancies' }}{{ trim($m->query) === '' ? '' : ' for “'.$m->query.'”' }}{{ trim($m->where) === '' ? '' : ' in '.$m->where }}
            @if ($filtered)<a href="/jobs?program=all">Clear filters</a>@endif</p>
        @if ($count > 1)
            <form method="get" action="/jobs" class="jobs-sort">
                <input type="hidden" name="program" value="{{ $m->programFilter ?? 'all' }}"><input type="hidden" name="q" value="{{ $m->query }}"><input type="hidden" name="where" value="{{ $m->where }}"><input type="hidden" name="type" value="{{ $m->filter }}">
                <label>Sort by
                    <select name="sort" data-autosubmit>
                        <option value="newest" @selected($m->sort === 'newest')>Newest</option>
                        <option value="closing" @selected($m->sort === 'closing')>Closing soon</option>
                        @if ($m->mySkills !== null || $m->matchScores !== null)<option value="match" @selected($m->sort === 'match')>Best match</option>@endif
                    </select>
                </label>
                <noscript><button class="button outline">Sort</button></noscript>
            </form>
        @endif
    </div>
    @endif

    @if ($count > 0)
        <div class="jobs-layout">
            <div class="jobs-list">
                @foreach ($m->board as $item)
                    @include('partials.job-card', ['item' => $item, 'mySkills' => $m->mySkills, 'selected' => $m->selected && $item['job']->id === $m->selected['job']->id, 'href' => '/jobs/'.$item['job']->id, 'panelHref' => $m->jobsUrl($item['job']->id), 'score' => $m->scoreFor($item['job']->id)])
                @endforeach
            </div>
            @if ($m->selected)
                <aside class="jobs-panel card" aria-label="Selected job">
                    @include('partials.job-detail', ['job' => $m->selected['job'], 'company' => $m->selected['company'], 'industry' => $m->selected['industry'], 'skills' => $m->selected['skills'], 'mySkills' => $m->mySkills, 'panel' => true, 'score' => $m->scoreFor($m->selected['job']->id), 'published' => true])
                </aside>
            @endif
        </div>
    @elseif ($m->error === null && count($examples) === 0 && ($m->external === null || count($m->external['jobs']) === 0))
        <div class="card empty jobs-empty j28-empty"><span class="j28-empty-icon" aria-hidden="true">{{ jm_icon('briefcase') }}</span>
            @if ($filtered)
                <h2>No WCC vacancies match your search</h2>
                <p>Try fewer words, another location or any job type.</p>
                <a class="button outline" href="/jobs?program=all">Clear filters</a>
            @else
                <h2>No vacancies are published right now</h2>
                <p>New WCC vacancies appear after Placement Office approval. Try another search or explore career paths.</p>
            @endif
        <a class="button outline" href="/jobs?program=all">Browse all programs</a>
        </div>
    @endif

    @if ($count > 0) @include('partials.career-examples', ['examples' => $examples]) @endif
    @if ($m->programFilter !== null)<p>External openings are not included in course-filtered results because their accepted programs are not verified. <a href="/jobs?program=all&amp;q={{ rawurlencode($m->query) }}&amp;where={{ rawurlencode($m->where) }}&amp;type={{ rawurlencode($m->filter ?? '') }}#remote-title">Search external openings with these keywords</a>.</p>@endif
    @if ($m->external !== null && $m->programFilter === null)
        @include('partials.external-jobs', ['m' => $m, 'limit' => null])
    @endif
    @if ($m->programFilter === null && $m->external !== null && $m->external['error'] === null && count($m->external['jobs']) > 0)
        <section class="j29-companies" aria-label="Companies in external results">
            <div class="j29-section-head"><div><h2>Companies in external results</h2><p>Listed by Remotive · Not WCC verified.</p></div><a href="/employers">See employers →</a></div>
            <div class="j29-company-grid">
                @foreach (collect($m->external['jobs'])->pluck('company')->unique(fn ($c) => mb_strtolower($c))->take(12) as $company)
                    <a href="/jobs?program=all&amp;q={{ rawurlencode($company) }}#remote-title" class="j29-company">@include('partials.job-company-logo', ['company' => $company])<strong>{{ $company }}</strong></a>
                @endforeach
            </div>
        </section>
    @endif
    <aside class="j28-help"><div><p class="j28-kicker">CAREER GUIDANCE</p><h2>Not sure where to start?</h2><p>Explore your options with Jay-Jay or learn how to prepare for your next application.</p></div><a class="button outline" href="/getting-started">Getting started</a></aside>
</section>
@endsection
