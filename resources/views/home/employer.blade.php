@extends('layouts.app')
@section('title', $employer->company_name)
@php
    $website = filter_var($employer->website, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', (string) $employer->website) ? $employer->website : null;
@endphp
@section('content')
<section class="page-container job-page">
    <a class="back-link" href="/employers">← Employers</a>
    <section class="card profile-top company-top" aria-labelledby="company-name">
        <div class="profile-cover" aria-hidden="true"></div>
        <div class="profile-identity">
            <span class="profile-avatar-lg company">{{ \App\Support\Labels::initials($employer->company_name) }}</span>
            <div class="profile-identity-text">
                <h1 id="company-name">{{ $employer->company_name }}</h1>
                <p class="profile-headline">{{ $employer->industry }}</p>
                <p class="post-sub"><span class="{{ $verified ? 'jm-company-trust' : 'post-badge' }}">{{ str_starts_with($employer->company_name, '[DEMO] ') ? 'Demo approval · fictional' : ($verified ? '✓ WCC reviewed employer' : 'Verification not confirmed') }}</span>{{ $company === null ? '' : ' · '.$company['posts'].' '.($company['posts'] === 1 ? 'post' : 'posts') }}</p>
            </div>
            <div class="page-actions">
                @if ($company !== null)
                    <form method="post" action="/feed/follow/{{ $employer->id }}">@csrf<input type="hidden" name="returnUrl" value="/employers/{{ $employer->id }}">
                        <button class="button {{ $company['following'] ? 'outline' : '' }}" aria-pressed="{{ $company['following'] ? 'true' : 'false' }}">{{ $company['following'] ? '✓ Following' : '+ Follow' }}</button>
                    </form>
                @endif
                @if ($website)<a class="button outline" href="{{ $website }}" target="_blank" rel="noopener noreferrer">Website ↗</a>@endif
            </div>
        </div>
    </section>

    <section class="card guide-section"><h2>Recruitment safety</h2><p>Confirm recruitment through an independent official company contact. Never pay application fees or share passwords or OTPs. A review badge is not a guarantee.</p><a href="/portal/contact-placement">Report suspicious recruitment</a></section>
    @if (trim((string) $employer->company_description) !== '')
        <section class="card guide-section"><h2>About</h2><p class="preserve-lines">{{ $employer->company_description }}</p></section>
    @endif

    <section class="card guide-section">
        <div class="workflow-list-heading"><h2>Open vacancies</h2><span class="workflow-chip">{{ $jobs->count() }}</span></div>
        @if ($jobs->isEmpty())<p>No open vacancies right now. Follow the company to see new hiring posts in your feed.</p>@endif
        <div class="jobs-list">
            @foreach ($jobs as $item)
                @include('partials.job-card', ['item' => $item, 'mySkills' => $mySkills, 'selected' => false, 'href' => '/jobs/'.$item['job']->id, 'panelHref' => null, 'score' => null])
            @endforeach
        </div>
    </section>

    <section class="card guide-section">
        <h2>Posts</h2>
        <p>Hiring updates and announcements from {{ $employer->company_name }}.</p>
        <a class="button outline" href="/feed?company={{ $employer->id }}">See posts</a>
    </section>
</section>
@endsection
