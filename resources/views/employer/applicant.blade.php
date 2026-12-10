@extends('layouts.app')
@section('title', 'Candidate review')
@section('content')
<p><a href="{{ route('employer.applicants', $job) }}">← Back to shortlist</a></p>
<div class="card job">
    @include('partials.score', ['value' => $detail['score']])
    <div style="flex:1">
        <h1 style="margin:0">{{ $application->is_identity_unmasked ? $application->profile->full_name : $application->profile->anonymousCode() }}</h1>
        <div class="muted">{{ $job->title }} · <span class="badge">{{ $application->status->label() }}</span></div>
        @if ($application->is_identity_unmasked)
            <p><strong>Contact:</strong> {{ $application->profile->user->email }} · {{ $application->profile->phone_number ?: 'no phone given' }}
                <br><span class="small muted">Identity shared by the candidate on {{ $application->unmask_approved_at->format('M d, Y g:i A') }}</span></p>
            <a class="btn btn-sm btn-ghost" href="{{ route('employer.resume', $application) }}">Download original resume</a>
        @endif
        <p>
            @if ($application->status->value === 'submitted')
                <form method="POST" action="{{ route('employer.shortlist', $application) }}" class="inline">@csrf<button class="btn btn-sm btn-ghost">Shortlist</button></form>
            @endif
            @if (in_array($application->status->value, ['submitted', 'shortlisted']))
                <form method="POST" action="{{ route('employer.interview', $application) }}" class="inline">@csrf<button class="btn btn-sm btn-gold">Request interview &amp; unmasking</button></form>
            @endif
            @if ($application->isUnmaskPending())<span class="badge b-warn">Interview requested {{ $application->unmask_requested_at->format('M d, Y') }} · awaiting candidate approval</span>@endif
        </p>
    </div>
</div>
<div class="grid g2">
    <div class="card"><h3>Why this rank</h3>@include('partials.xai', ['contributions' => $detail['contributions']])</div>
    <div class="card">
        <h3>Matched</h3><div class="chips">@forelse ($detail['matched'] as $s)<span class="chip ok">✓ {{ $s }}</span>@empty<span class="muted">None</span>@endforelse</div>
        <h3 style="margin-top:18px">Missing</h3><div class="chips">@forelse ($detail['missing'] as $s)<span class="chip miss">{{ $s }}</span>@empty<span class="muted">None</span>@endforelse</div>
        @if ($application->cover_note)<h3 style="margin-top:18px">Candidate note</h3><p class="small" style="white-space:pre-line">{{ $application->cover_note }}</p>@endif
    </div>
</div>
@if ($application->profile->portfolioItems->isNotEmpty())
<div class="card">
    <h3>Portfolio</h3>
    @foreach ($application->profile->portfolioItems as $item)
        <div style="padding:8px 0;border-bottom:1px dashed var(--line)">
            <span class="badge">{{ $item->project_type }}</span> <strong>{{ $item->title }}</strong> @if ($item->year)<span class="small muted">· {{ $item->year }}</span>@endif
            <p class="small" style="white-space:pre-line;margin:4px 0">{{ $application->is_identity_unmasked ? $item->description : app(\App\Services\AI\PiiMasker::class)->mask($item->description, $application->profile) }}</p>
            @if ($item->url)
                @if ($application->is_identity_unmasked)<a class="small" href="{{ $item->url }}" target="_blank" rel="noopener noreferrer">{{ $item->url }}</a>
                @else<span class="small muted">Link shared after the candidate approves an interview request.</span>@endif
            @endif
        </div>
    @endforeach
</div>
@endif
<div class="card">
    <h3>{{ $application->is_identity_unmasked ? 'Resume text' : 'Privacy-masked resume' }}</h3>
    <pre class="resume">{{ $application->is_identity_unmasked ? $application->resume->extracted_text : $application->resume->anonymized_text }}</pre>
</div>
@endsection
