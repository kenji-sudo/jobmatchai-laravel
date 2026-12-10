@extends('layouts.app')
@section('title', 'Employers')
@php
    use App\Support\Labels;
    $companies = $m->external ? collect($m->external['jobs'])->groupBy(fn ($j) => mb_strtolower($j['company']))
        ->sortBy(fn ($g) => [-$g->count(), $g->first()['company']])->take(30) : null;
    $externalCount = $companies?->count() ?? 0;
    $openingCount = $companies?->sum(fn ($g) => $g->count()) ?? 0;
    $externalOk = $m->external !== null && $m->external['error'] === null;
@endphp
@section('content')
<section class="page-container jobs-page skills30 employers32">
    <header class="s30-hero jm54-banner"><div class="jm54-copy"><div class="s30-intro"><p class="s30-kicker">WCC · EMPLOYER NETWORK</p><h1>Meet your future.<br><span>Discover employers.</span></h1><p>Explore companies, discover career opportunities and connect with employers through the WCC career portal.</p>
            <div class="s30-actions"><a class="s30-gold" href="#e32-remote">Explore companies</a><a class="s30-outline" href="/jobs">Find jobs</a></div>
        </div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>
    <div class="s30-stats">
        <div><span class="s30-icon">{{ jm_icon('briefcase') }}</span><strong>{{ $m->error === null ? $m->employers->count() : '—' }}</strong><small>WCC reviewed employers</small></div>
        <div><span class="s30-icon">{{ jm_icon('target') }}</span><strong>{{ $externalOk ? $externalCount : '—' }}</strong><small>External companies shown</small></div>
        <div><span class="s30-icon">{{ jm_icon('skills') }}</span><strong>{{ $externalOk ? $openingCount : '—' }}</strong><small>External listings shown</small></div>
    </div>
    @if ($m->error)<p class="csharp-alert" role="alert">{{ $m->error }}</p>@endif
    <section class="s30-panel e32-section" aria-labelledby="e32-wcc">
        <div class="e32-heading"><div><p class="s30-kicker">WCC EMPLOYER NETWORK</p><h2 id="e32-wcc">Verified hiring partners</h2></div><a class="button outline" href="/jobs">Browse jobs</a></div>
        @if ($m->employers->isNotEmpty())
            <div class="e32-grid">
            @foreach ($m->employers as $employer)
                <article class="e32-card"><div class="e32-company"><span class="e32-logo" aria-hidden="true">{{ Labels::initials($employer->company_name) }}</span><div><h3><a href="/employers/{{ $employer->id }}">{{ $employer->company_name }}</a></h3><p>{{ $employer->industry }}</p></div></div><p class="e32-trust">{{ str_starts_with($employer->company_name, '[DEMO] ') ? 'Demo approval · fictional' : '✓ WCC reviewed employer' }}</p><a class="e32-link" href="/employers/{{ $employer->id }}">View company profile →</a></article>
            @endforeach
            </div>
        @elseif ($m->error === null)
            <div class="e32-notice"><div><h3>Discover more career opportunities</h3><p>No WCC-approved hiring companies are listed right now. Explore external employers below or browse career paths by your academic program.</p></div><a class="button outline" href="#e32-remote">Explore external companies ↓</a></div>
        @endif
    </section>
    <section class="s30-panel e32-section" id="e32-remote" aria-labelledby="remote-companies">
        <div class="e32-heading"><div><p class="s30-kicker">GLOBAL CAREER DISCOVERY</p><h2 id="remote-companies">Companies hiring remotely</h2><p>Listings from <a href="https://remotive.com/remote-jobs" target="_blank" rel="noopener noreferrer">Remotive</a>. External employers are not WCC verified; confirm availability and location eligibility before applying.</p></div><span class="e32-count">{{ $externalCount }} companies shown</span></div>
        @if ($m->external && $m->external['error'])<p class="csharp-alert" role="alert">{{ $m->external['error'] }}</p>@endif
        @if ($companies && $companies->isNotEmpty())
            <div class="e32-grid">
            @foreach ($companies as $company)
                @php($first = $company->first())
                <article class="e32-card">
                    <div class="e32-company"><span class="e32-logo" aria-hidden="true">{{ Labels::initials($first['company']) }}</span><div><h3><a href="{{ $first['url'] }}" target="_blank" rel="noopener noreferrer">{{ $first['company'] }}</a></h3><p>{{ $company->count() }} listed {{ $company->count() === 1 ? 'opening' : 'openings' }}</p></div></div>
                    <p class="e32-external">External · Not WCC verified</p>
                    <details class="e32-roles"><summary>View opportunities <span aria-hidden="true">⌄</span></summary><ul>
                    @foreach ($company as $job)<li><a href="{{ $job['url'] }}" target="_blank" rel="noopener noreferrer">{{ $job['title'] }} ↗</a><small>{{ $job['location'] }}</small></li>@endforeach
                    </ul></details>
                </article>
            @endforeach
            </div>
        @else
            <div class="e32-notice"><div><h3>Explore career paths by industry</h3><p>External listings are currently unavailable. You can still browse career examples and check the source directly.</p></div><a class="button outline" href="https://remotive.com/remote-jobs" target="_blank" rel="noopener noreferrer">Visit Remotive ↗</a></div>
        @endif
    </section>
    <section class="s30-panel e32-section"><div class="e32-heading"><div><p class="s30-kicker">CAREER EXPLORATION</p><h2>Discover industries</h2><p>Career planning categories, not employer vacancies.</p></div></div><div class="e32-industries">
        @foreach (['Information technology', 'Healthcare', 'Business and finance', 'Hospitality', 'Education', 'Engineering', 'Customer service', 'Creative and media'] as $industry)<a href="/jobs?q={{ rawurlencode($industry) }}">{{ $industry }} <span aria-hidden="true">↗</span></a>@endforeach
    </div></section>
    <aside class="s30-help"><div class="s30-help-art">@include('partials.career-guide-mascot', ['mood' => 'employers'])</div><div><p class="s30-kicker">A LITTLE HELP FROM JAY-JAY</p><h2>Find the right employer for you.</h2><p>Research companies, check recruitment requirements and never pay an upfront fee to apply.</p><a href="/assistant">Ask Jay-Jay →</a> <a href="/getting-started">Career guide →</a></div></aside>
</section>
@endsection
