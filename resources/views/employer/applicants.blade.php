@extends('layouts.app')
@section('title', 'Applicants')
@section('content')
<h1>Ranked shortlist · {{ $job->title }}</h1>
<p class="muted">Candidates are anonymised. Names, contact details and original resumes are revealed only after you request an interview and the candidate approves (RA 10173).</p>
@forelse ($applications as $i => $a)
    <div class="card job">
        @include('partials.score', ['value' => $a->match->rf_match_score])
        <div style="flex:1">
            <h3>#{{ $i + 1 }} · {{ $a->is_identity_unmasked ? $a->profile->full_name : $a->profile->anonymousCode() }}</h3>
            <div class="small muted">{{ $a->profile->seeker_type->label() }} · {{ $a->profile->academic_program }} · applied {{ $a->created_at->format('M d, Y') }}</div>
            <p><span class="badge">{{ $a->status->label() }}</span> @if ($a->isUnmaskPending())<span class="badge b-warn">Awaiting candidate approval</span>@endif</p>
            @if ($a->match->missing_skills_summary)<p class="small" style="color:var(--bad)">{{ $a->match->missing_skills_summary }}</p>@endif
            <a class="btn btn-sm" href="{{ route('employer.applicant', $a) }}">Review explanation</a>
        </div>
    </div>
@empty
    <div class="card muted">No applications yet.</div>
@endforelse
@endsection
