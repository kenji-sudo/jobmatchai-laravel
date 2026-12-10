@extends('layouts.app')
@section('title', 'Sample data')
@section('portal', '1')
@section('content')
<link rel="stylesheet" href="{{ jm_asset('/css/jobmatch-sample-57.css') }}" />
<div class="sd57">
    <header class="sd57-hero">
        <div class="sd57-copy">
            <p class="sd57-kicker">WCC · Placement Office</p>
            <h1>Sample data management</h1>
            <p>Find and remove fictional sample records that a database carried over from the earlier system may still contain.</p>
            <span class="sd57-tag">Real recruitment only</span>
        </div>
        <div class="sd57-art" aria-hidden="true">
            <div class="sd57-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div>
            <div><strong>Hi, I’m Jay-Jay!</strong><p>Let’s keep practice and real recruitment separate.</p></div>
        </div>
    </header>
    <section class="sd57-note" aria-labelledby="sd57-practice">
        <div class="sd57-icon" aria-hidden="true">◇</div>
        <div>
            <h2 id="sd57-practice">This installation does not create sample data</h2>
            <p>Fictional companies and vacancies are never generated here, so candidates are not shown made-up opportunities as real ones. Partner companies and vacancies are entered through Career Center encoding or by verified employers.</p>
            <nav class="sd57-actions" aria-label="Shortcuts"><a class="button" href="/staff/encode">Encode a company</a><a class="button outline" href="/jobs">View jobs</a><a class="button outline" href="/staff/skills">Manage skills</a></nav>
        </div>
    </section>
    <section class="sd57-stats" aria-label="Current sample record counts">
        <div><span>Sample accounts</span><strong>{{ $status->accounts }}</strong></div>
        <div><span>Companies</span><strong>{{ $status->companies }}</strong></div>
        <div><span>Vacancies</span><strong>{{ $status->vacancies }}</strong></div>
        <div><span>Feed posts</span><strong>{{ $status->posts }}</strong></div>
        <div><span>Applications</span><strong>{{ $status->applications }}</strong></div>
    </section>
    <div class="sd57-grid">
        <section class="sd57-card sd57-remove">
            <div class="sd57-card-head"><div class="sd57-icon" aria-hidden="true">−</div><div><p class="sd57-label">Workspace cleanup</p><h2>Remove sample data</h2></div></div>
            <p>Deletes accounts on the reserved <strong>@sample.wcc-jobmatch.test</strong> domain and their attached companies, vacancies, applications, messages, feed posts and registrar rows in the reserved <strong>SD</strong> range.</p>
            <p>Real accounts are retained, but their likes, comments and applications on sample content are also removed.</p>
            <p class="sd57-warning"><strong>Back up first.</strong> This action cannot be undone.</p>
            @if ($status->present)
                <form method="post" action="/staff/sample-data/remove">@csrf
                    <label class="sd57-confirm"><input type="checkbox" name="confirm" value="true" required /> <span>I understand the sample data will be permanently removed.</span></label>
                    <button class="button danger sd57-delete" type="submit">Remove sample data</button>
                </form>
            @else
                <p class="sd57-state">No sample data to remove.</p>
            @endif
        </section>
    </div>
</div>
@endsection
