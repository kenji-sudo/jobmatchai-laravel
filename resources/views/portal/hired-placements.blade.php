@extends('layouts.app')
@section('title', 'Placements')
@section('portal', '1')
@section('content')
@php
    $employer = $authUser->hasRole('Employer');
    $records = $rows->sortByDesc('updated_at')->values();
    $roles = $records->map(fn ($x) => mb_strtolower($x->job_title))->unique()->count();
    $now = now('UTC');
    $monthly = $records->filter(fn ($x) => $x->updated_at && $x->updated_at->year === $now->year && $x->updated_at->month === $now->month)->count();
@endphp
<link rel="stylesheet" href="{{ jm_asset('/css/jobmatch-hiring-51.css') }}">
<div class="jm51-hiring">
    <header class="jm51-hero jm54-banner"><div class="jm54-copy"><div><p class="jm51-kicker">WCC · {{ $employer ? 'EMPLOYER PORTAL' : 'PLACEMENT OFFICE' }}</p>
        <h1>Hiring outcomes</h1><p>Celebrate successful recruitment and review applications recorded as hired.</p>
        <a class="jm51-action" href="/portal/applications">{{ $employer ? 'Review applicants' : 'View applications' }} <span aria-hidden="true">→</span></a></div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>
    <div class="jm51-stats" aria-label="Hiring record summary">
        <section><span class="jm51-icon">{{ jm_icon('check') }}</span><div><small>Hired applications</small><strong>{{ $records->count() }}</strong></div></section>
        <section><span class="jm51-icon">{{ jm_icon('briefcase') }}</span><div><small>Distinct job titles</small><strong>{{ $roles }}</strong></div></section>
        <section><span class="jm51-icon">{{ jm_icon('clock') }}</span><div><small>Hired records updated this month (UTC)</small><strong>{{ $monthly }}</strong></div></section>
    </div>
    <div class="jm51-grid">
        <section class="jm51-panel">
            <header class="jm51-heading"><div><p class="jm51-kicker">RECRUITMENT HISTORY</p><h2>{{ $records->count() }} hired applications</h2></div><span class="jm51-count">{{ $records->count() }} records</span></header>
            @if ($records->isEmpty())
                <div class="jm51-empty"><span class="jm51-icon">{{ jm_icon('briefcase') }}</span><h3>No hired applications recorded yet.</h3><p>Applications appear here when their recruitment status is marked as Hired. Review your applications to follow recruitment progress.</p><a class="jm51-action" href="/portal/applications">View applications</a></div>
            @endif
            @foreach ($records as $row)
                <article class="jm51-record"><span class="jm51-icon">{{ jm_icon('check') }}</span><div class="jm51-record-info"><h3>{{ $row->candidate_name }}</h3><p>{{ $row->job_title }}</p><small>Record updated {{ $row->updated_at?->format('d M Y') }} UTC</small></div><span class="jm51-status">Hired</span></article>
            @endforeach
        </section>
        <aside class="jm51-side">
            <section class="jm51-panel"><p class="jm51-kicker">RECRUITMENT GUIDE</p><h2>From application to hire</h2><p class="jm51-muted">Suggested steps, not a record of completed actions.</p><ol class="jm51-steps"><li><span>01</span><div><strong>Review applications</strong><small>Evaluate relevant skills and qualifications.</small></div></li><li><span>02</span><div><strong>Interview candidates</strong><small>Discuss role requirements and expectations.</small></div></li><li><span>03</span><div><strong>Record hiring outcome</strong><small>Update the application after a hiring decision.</small></div></li></ol></section>
            <section class="jm51-panel jm51-tip"><p class="jm51-kicker">A LITTLE HELP FROM JAY-JAY</p><h2>Great talent starts here.</h2><p>Keep recruitment records accurate and give candidates clear updates.</p><a href="/portal/assistant">Ask Jay-Jay →</a></section>
        </aside>
    </div>
</div>
@endsection
