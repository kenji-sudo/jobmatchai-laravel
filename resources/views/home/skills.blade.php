@extends('layouts.app')
@section('title', 'Skills')
@php
    $filtered = trim($m->query) !== '' || ! empty($m->filter);
    $order = array_flip(\App\Models\Skill::CATEGORIES);
    $groups = $m->skills->groupBy('category')->sortBy(fn ($g, $k) => $order[$k] ?? 99);
    $candidate = auth()->user()?->role === 'Student';
@endphp
@section('content')
<section class="page-container jobs-page skills30">
    <header class="s30-hero jm54-banner"><div class="jm54-copy"><div class="s30-intro">
            <p class="s30-kicker">WCC · CAREER DEVELOPMENT</p>
            <h1>Build skills.<br><span>Unlock your potential.</span></h1>
            <p>Explore the skills employers ask for, discover new strengths and prepare for your next career opportunity.</p>
            <div class="s30-actions"><a class="s30-gold" href="#s30-search">Explore skills</a>@if ($candidate)<a class="s30-outline" href="/portal/skills">My skills</a>@else<a class="s30-outline" href="/getting-started">Career guide</a>@endif</div>
        </div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>
    <div class="s30-stats">
        <div><span class="s30-icon">{{ jm_icon('skills') }}</span><strong>{{ $m->error === null ? $m->skills->count() : '—' }}</strong><small>{{ $filtered ? 'Matching skills' : 'Skills in catalog' }}</small></div>
        <div><span class="s30-icon">{{ jm_icon('briefcase') }}</span><strong>{{ $m->error === null ? $groups->count() : '—' }}</strong><small>Categories shown</small></div>
        <div><span class="s30-icon">{{ jm_icon('target') }}</span><strong>All programs</strong><small>Explore across industries</small></div>
    </div>
    <section class="s30-panel" id="s30-search">
        <p class="s30-kicker">DISCOVER YOUR STRENGTHS</p><h2>Find a skill</h2>
        <form class="jobs-search skills-search s30-form" role="search" method="get" action="/skills">
            <label><span>Skill</span><input name="q" value="{{ $m->query }}" placeholder="e.g. SQL, Customer Service" autocomplete="off"></label>
            <label><span>Category</span><select name="category"><option value="">All categories</option>@foreach (\App\Models\Skill::CATEGORIES as $category)<option @selected($m->filter === $category) value="{{ $category }}">{{ $category }}</option>@endforeach</select></label>
            <button class="button">Search</button>
        </form>
        <nav class="s30-filters" aria-label="Skill categories">
            <a href="/skills?q={{ rawurlencode($m->query) }}" @if (empty($m->filter)) aria-current="true" @endif>All categories</a>
            @foreach (\App\Models\Skill::CATEGORIES as $category)
                <a href="/skills?q={{ rawurlencode($m->query) }}&amp;category={{ $category }}" @if ($m->filter === $category) aria-current="true" @endif>{{ $category }}</a>
            @endforeach
        </nav>
    </section>
    @if ($m->error)<p class="csharp-alert" role="alert">{{ $m->error }}</p>@endif
    <div class="s30-toolbar"><div><p class="s30-kicker">WCC SKILLS DIRECTORY</p><h2>Browse skills by category</h2><p role="status">@if ($m->error === null)<strong>{{ $m->skills->count() }}</strong> {{ $m->skills->count() === 1 ? 'skill' : 'skills' }}{{ $filtered ? ' match' : ' in the catalog' }}@else Catalog availability could not be checked.@endif @if ($filtered)<a href="/skills">Clear filters</a>@endif</p></div>
        @if ($candidate)<a class="button outline" href="/portal/skills">Add skills to my profile</a>@endif
    </div>
    @if ($m->skills->isEmpty() && $m->error === null)
        <section class="s30-panel s30-empty"><div class="s30-empty-art">@include('partials.career-guide-mascot', ['mood' => 'empty'])</div><div>
            @if (! $filtered)<h2>The skills catalog is empty</h2><p>The Placement Office has not added skills yet. Explore the career guide in the meantime.</p><a href="/getting-started">Getting started →</a>
            @else<h2>No skills match this search</h2><p>Try another name or category.</p><a class="button outline" href="/skills">Clear filters</a>@endif
        </div></section>
    @endif
    @foreach ($groups as $category => $group)
        <details class="s30-panel s30-category" @if ($groups->count() === 1 || $filtered || $loop->first) open @endif>
            <summary><span class="s30-icon">{{ jm_icon('skills') }}</span><span class="s30-category-name">{{ $category }}<small>Alphabetical directory · Select a skill to find jobs</small></span><span class="s30-count">{{ $group->count() }} skills</span><span class="s30-chevron" aria-hidden="true">⌄</span></summary>
            <div class="s30-category-body">
                <ul class="s31-skill-grid" aria-label="Skills in this category">
                    @foreach ($group->sortBy(fn ($s) => mb_strtolower($s->name)) as $skill)
                        <li class="s31-skill-card">
                            <a href="/jobs?q={{ rawurlencode($skill->name) }}"><span class="s31-skill-name">{{ $skill->name }}</span><span class="s31-arrow" aria-hidden="true">↗</span></a>
                            @if (trim((string) $skill->description) !== '')
                                <details class="s30-description"><summary>Skill details</summary><p>{{ $skill->description }}</p></details>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </details>
    @endforeach
    <aside class="s30-help"><div class="s30-help-art">@include('partials.career-guide-mascot', ['mood' => 'catalog'])</div><div><p class="s30-kicker">A LITTLE HELP FROM JAY-JAY</p><h2>Not sure which skills to learn next?</h2><p>Explore career paths and identify skills that can help you prepare for your next opportunity.</p><a href="/assistant">Ask Jay-Jay →</a> <a href="/getting-started">Read the career guide →</a></div></aside>
</section>
@endsection
