@extends('layouts.app')
@section('title', $job->title)
@section('content')
<div class="card">
    <span class="badge">{{ $job->employment_type->label() }}</span>
    @if (! $job->isOpen())<span class="badge b-warn">{{ $job->status->label() }}</span>@endif
    <h1 style="margin:8px 0 4px">{{ $job->title }}</h1>
    <div class="muted">{{ $job->employer->company_name }}@if ($job->employer->companyProfile) ({{ $job->employer->companyProfile->industry }})@endif · {{ $job->location ?: 'Location not stated' }}
        @if ($job->deadline) · Apply by {{ $job->deadline->format('M d, Y') }} @endif</div>
    @if ($job->salary_benefits)<p><strong>Salary / benefits:</strong> {{ $job->salary_benefits }}</p>@endif
    @if ($job->min_experience_years > 0)<p><strong>Experience:</strong> {{ $job->min_experience_years }} year(s)</p>@endif
    @if ($job->target_programs)<p><strong>Target programs:</strong> {{ implode(', ', $job->target_programs) }}</p>@endif
    <h3>Description</h3>
    <p style="white-space:pre-line">{{ $job->description }}</p>
    <h3>Skills</h3>
    <div class="chips">
        @foreach ($job->skills as $s)
            <span class="chip">{{ $s->canonical_name }}{{ $s->pivot->is_required ? '' : ' (preferred)' }}</span>
        @endforeach
    </div>
</div>

@auth
    @if (auth()->user()->role === \App\Enums\UserRole::JobSeeker && $job->isOpen())
        <div class="card">
            <a class="btn btn-ghost" href="{{ route('seeker.match', $job) }}">See my match &amp; skill gaps</a>
            @if ($application && $application->status !== \App\Enums\ApplicationStatus::Withdrawn)
                <p><span class="badge b-ok">You applied · {{ $application->status->label() }}</span></p>
            @else
                @php($resumes = auth()->user()->profile->resumes()->whereNotNull('extracted_text')->get())
                @if ($resumes->isEmpty())
                    <p class="muted">Upload a resume to apply. <a href="{{ route('seeker.resumes.index') }}">Upload resume</a></p>
                @else
                    <form method="POST" action="{{ route('seeker.applications.store', $job) }}">
                        @csrf
                        <label for="resume_id">Resume version to submit</label>
                        <select id="resume_id" name="resume_id">
                            @foreach ($resumes as $r)<option value="{{ $r->id }}" @selected($r->is_primary)>{{ $r->original_filename }}{{ $r->is_primary ? ' (primary)' : '' }}</option>@endforeach
                        </select>
                        <label for="cover_note">Short note to the employer (optional)</label>
                        <textarea id="cover_note" name="cover_note" maxlength="2000" placeholder="Avoid personal contact details here; your identity is masked until you approve an interview request."></textarea>
                        <p><button class="btn btn-gold">Apply voluntarily</button></p>
                    </form>
                @endif
            @endif
        </div>
    @endif
@else
    <div class="card"><a class="btn" href="{{ route('login') }}">Sign in to see your match and apply</a></div>
@endauth
@endsection
