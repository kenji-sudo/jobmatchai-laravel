@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<section class="hero">
    <h1>Welcome back, {{ \Illuminate\Support\Str::of($profile->full_name)->before(' ') }}</h1>
    <p>{{ $profile->seeker_type->label() }} · {{ $profile->academic_program ?: 'Program not set' }}</p>
</section>
@if ($pendingUnmask)
    <div class="alert alert-warn">{{ $pendingUnmask }} employer interview request(s) are waiting for your approval. <a href="{{ route('seeker.applications.index') }}">Review</a></div>
@endif
<div class="grid g2">
    <div class="card">
        <h3>Primary resume</h3>
        @if ($resume)
            <p><strong>{{ $resume->original_filename }}</strong></p>
            @if ($resume->processing_error)<p class="badge b-bad">{{ $resume->processing_error }}</p>
            @elseif (! $resume->extracted_text)<p class="badge b-warn">Processing…</p>@endif
            <a class="btn btn-ghost btn-sm" href="{{ route('seeker.resumes.show', $resume) }}">View analysis</a>
        @else
            <p class="muted">No resume yet. Upload one to get ranked recommendations.</p>
            <a class="btn btn-gold btn-sm" href="{{ route('seeker.resumes.index') }}">Upload resume</a>
        @endif
    </div>
    <div class="card">
        <h3>Recent applications</h3>
        @forelse ($applications as $a)
            <div class="small">{{ $a->jobPosting->title }} — {{ $a->jobPosting->employer->company_name }} <span class="badge">{{ $a->status->label() }}</span></div>
        @empty
            <p class="muted">You have not applied anywhere yet.</p>
        @endforelse
    </div>
</div>
<h2>Top matches</h2>
@forelse ($top as $m)
    @include('partials.job-card', ['job' => $m->jobPosting, 'score' => $m->rf_match_score])
@empty
    <div class="card muted">Recommendations appear once your primary resume is processed and vacancies are open.</div>
@endforelse
@if ($top->isNotEmpty())<a class="btn" href="{{ route('seeker.recommendations') }}">All recommendations</a>@endif
@endsection
