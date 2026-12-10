@extends('layouts.app')
@section('title', 'Feed')
@section('portal', '1')
@section('content')
@php $draft = session('PostDraft'); $tab = fn ($f) => $company === '' && $filter === $f ? 'page' : null; @endphp
<div class="feed18">
<header class="feed18-hero jm54-banner"><div class="jm54-copy"><div class="feed18-copy">
        <p class="eyebrow">WCC COMMUNITY</p>
        @if ($companyName)<h1>{{ $companyName }}</h1>@else<h1>WCC Community <span>Feed</span></h1>@endif
        <p>{{ $companyName ? 'Updates from this company.' : 'Discover hiring updates, career tips, campus announcements and Placement Office guidance.' }}</p>
    </div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>

<div class="feed-layout">
    <div class="feed-main">
        @if ($canPost)
            @unless ($employer)
                <details class="card feed18-staff-templates"><summary>Placement Office · ready-to-review post templates</summary>
                    <p>Copy and review a template in the announcement form below. Publish only information approved for your institution.</p>
                    <p><strong>Resume preparation:</strong> Before applying, review your resume for accuracy, confirm your skills and tailor it to the vacancy. Visit Getting Started for guidance.</p>
                    <p><strong>OJT preparation:</strong> Check your program's internship requirements with the school before accepting an offer. Use Find jobs to explore opportunities and verify the employer.</p>
                    <p><strong>Recruitment safety:</strong> Never share passwords or pay recruitment fees in response to unverified job messages. Report suspicious posts to the Placement Office.</p>
                </details>
            @endunless
            <form method="post" action="/feed" class="card composer">@csrf
                <label for="post-body" class="composer-label">{{ $employer ? 'Share a hiring update' : 'Post an announcement' }}</label>
                <textarea id="post-body" name="body" rows="3" maxlength="3000" required placeholder="{{ $employer ? "We're hiring… / Meet us at the job fair… / Internship slots open for…" : 'Job fair, OJT reminders, workshops…' }}">{{ $draft }}</textarea>
                <details class="jm-draft-preview"><summary>Preview your post</summary><article class="jm-feed-example"><span class="jm-role-badge">Draft · not published</span><h3>{{ $employer ? 'Hiring update' : 'Placement Office announcement' }}</h3><p class="preserve-lines" data-jm-post-preview>Write your announcement above to see how it will look.</p><p class="post-sub" data-jm-job-preview hidden></p></article></details><div class="composer-foot">
                    @if ($employer && $myJobs->isNotEmpty())
                        <label class="composer-attach">Attach a vacancy
                            <select name="jobId"><option value="">None</option>@foreach ($myJobs as $item)<option value="{{ $item['job']->id }}">{{ $item['job']->title }}</option>@endforeach</select>
                        </label>
                    @endif
                    <p class="post-sub">Posts appear right away. Keep fees, passwords and personal details out of posts.</p>
                    <button class="button">Post</button>
                </div>
            </form>
        @elseif ($blocked)
            <p class="csharp-alert" role="status">{{ $blocked }}</p>
        @endif

        <nav class="feed-tabs" aria-label="Feed filter">
            <a href="/feed" @if ($tab('all')) aria-current="page" @endif>All posts</a>
            <a href="/feed?filter=following" @if ($tab('following')) aria-current="page" @endif>Following</a>
            <a href="/feed#career-resources">Career resources</a>
            @if ($companyName)<a href="/feed?company={{ $company }}" aria-current="page">{{ $companyName }}</a>@endif
        </nav>

        @if ($posts->isEmpty())
            <div class="card feed18-notice">
                <strong>{{ $filter === 'following' ? 'No updates from followed companies yet' : 'No published community updates yet' }}</strong>
                <p>{{ $filter === 'following' ? 'Follow verified companies to receive their updates.' : ($company !== '' ? 'This company has not published any visible updates yet.' : 'Official announcements and employer posts will appear here. Explore the career resources below in the meantime.') }}</p>
                @if ($filter === 'following')<a href="/feed">See all posts →</a>@endif
            </div>
        @endif
        @foreach ($posts as $post)
            @include('feed.post', ['post' => $post])
        @endforeach
        @if ($nextBefore)
            <a class="button outline feed-more" href="/feed?{{ $filter === 'following' ? 'filter=following&' : '' }}{{ $company !== '' ? 'company='.$company.'&' : '' }}before={{ rawurlencode($nextBefore->copy()->utc()->format('Y-m-d\TH:i:s.u\Z')) }}">Show older posts</a>
        @endif
        @if ($filter === 'all' && $company === '')
            <section id="career-resources" class="feed18-resources" aria-label="Career resources">
                <div class="feed18-section-heading"><h2>Career resources</h2><p>Practical guidance for every WCC program.</p></div>
                @include('feed.career-resources')
            </section>
        @endif
    </div>

    <aside class="feed-rail" aria-label="Suggestions">
        @if ($jobs->isNotEmpty())
            <section class="card guide-section">
                <h2>{{ $scores ? 'Jobs for you' : 'Latest jobs' }}</h2>
                <ul class="rail-list">
                    @foreach ($jobs as $item)
                        <li>
                            <a href="/jobs/{{ $item['job']->id }}"><strong>{{ $item['job']->title }}</strong></a>
                            <span>{{ $item['company'] }} · {{ $item['job']->location }}</span>
                            @if ($scores && isset($scores[(string) $item['job']->id]))
                                @php $score = $scores[(string) $item['job']->id]; [$bandLabel, $bandCss] = \App\Support\Labels::band($score); @endphp
                                <span class="match-score-badge {{ $bandCss }}">{{ round($score) }}% match</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <a href="{{ $scores ? '/portal/recommendations' : '/jobs' }}">{{ $scores ? 'See all job matches →' : 'See all jobs →' }}</a>
            </section>
        @endif
        <section class="card guide-section">
            <h2>Companies to follow</h2><p>Discover verified employers and follow their recruitment updates.</p>
            @if ($companies->isEmpty())<p>Verified companies will appear here.</p>@endif
            <ul class="rail-list">
                @foreach ($companies->take(6) as $c)
                    <li class="rail-company">
                        <span class="job-logo" aria-hidden="true">{{ \App\Support\Labels::initials($c['company_name']) }}</span>
                        <span><a href="/feed?company={{ $c['employer_id'] }}"><strong>{{ $c['company_name'] }}</strong></a><span>{{ $c['industry'] }} · {{ $c['posts'] }} {{ $c['posts'] === 1 ? 'post' : 'posts' }}</span></span>
                        <form method="post" action="/feed/follow/{{ $c['employer_id'] }}">@csrf<input type="hidden" name="returnUrl" value="{{ request()->getRequestUri() }}">
                            <button class="button outline" aria-pressed="{{ $c['following'] ? 'true' : 'false' }}" aria-label="{{ $c['following'] ? 'Unfollow' : 'Follow' }} {{ $c['company_name'] }}">{{ $c['following'] ? 'Following' : '+ Follow' }}</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <a class="feed18-link" href="/employers">Explore companies →</a>
        </section>
        <section class="card feed18-topics"><h2>Explore career topics</h2><div class="feed18-chips"><a href="/getting-started"># Resume tips</a><a href="/getting-started"># Interview prep</a><a href="/jobs"># OJT opportunities</a><a href="/skills"># In-demand skills</a><a href="/jobs"># Career growth</a></div></section>
        <section class="card feed18-help"><div class="feed18-help-art">@include('partials.career-guide-mascot', ['mood' => 'feedhelp'])</div><div><h2>Hi, I’m Jay-Jay!</h2><p>Need help finding opportunities or preparing for interviews?</p><a class="feed18-gold" href="/portal/assistant">Ask Jay-Jay →</a></div></section>
        @if (auth()->user()->isStaff())
            <section class="card guide-section"><h2>Moderation</h2><p>Review posts and comments people have reported.</p><a class="button outline" href="/staff/feed">Open reports</a></section>
        @endif
    </aside>
</div>
</div>
@endsection
