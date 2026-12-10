@extends('layouts.app')
@section('title', $authUser->hasRole('Employer') ? 'Applicants' : 'Applications')
@section('portal', '1')
@section('content')
@php
    // Withdrawn is the candidate's own action, so the employer list leaves it out (same as C#).
    $transitions = collect(\App\Services\Workflow\Workflow::TRANSITIONS)->map(fn ($n) => array_values(array_diff($n, ['Withdrawn'])))->all();
    $reviewer = $authUser->hasRole('Employer');
    $staff = $authUser->isStaff();
@endphp
<div class="apps25">
<section class="workflow-hero jm16-head jm16-applications jm54-banner"><div class="jm54-copy"><div><p class="eyebrow">{{ $staff ? 'Placement office' : ($reviewer ? 'Hiring' : 'Activity') }}</p><h1>{{ $reviewer && ! $staff ? 'Applicants' : 'Applications' }}</h1><p>{{ $staff ? 'Status summaries of every application. Candidate details stay private to the employer.' : ($reviewer ? 'Review applicants, move them to the next step and keep them informed.' : "Follow each application's status. Employer updates also arrive in your inbox.") }}</p></div><div class="page-actions"><a class="button outline" href="/portal/inbox">Open inbox</a>@if (! $staff && ! $reviewer)<a class="button" href="/jobs">Explore jobs</a>@endif</div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></section>
<div class="apps25-stats" aria-label="Portal application summary">
    <div><small>Portal applications</small><strong>{{ $rows->count() }}</strong></div>
    <div><small>In progress</small><strong>{{ $rows->whereIn('status', ['Submitted', 'Under review', 'Shortlisted'])->count() }}</strong></div>
    <div><small>Interviews</small><strong>{{ $rows->where('status', 'Interview')->count() }}</strong></div>
    <div><small>Offers / hired</small><strong>{{ $rows->whereIn('status', ['Offered', 'Hired'])->count() }}</strong></div>
</div>
<section class="apps25-heading"><div><p class="eyebrow">APPLICATION TRACKER</p><h2>Portal applications</h2></div><span>{{ $rows->count() }} records</span></section>
@if ($rows->isEmpty())<section class="workflow-empty card apps25-empty"><div class="jm16-empty-art">@include('partials.career-guide-mascot', ['mood' => 'applications'])</div><h2>{{ $staff ? 'No portal applications yet' : ($reviewer ? 'No applicants yet' : 'Your next opportunity starts here.') }}</h2><p>{{ $staff ? 'Applications submitted through the portal will appear here.' : ($reviewer ? 'Applications for your vacancies will appear here once candidates apply.' : 'You have not submitted an application yet. Explore a role and introduce yourself.') }}</p>@if ($staff)<a class="button" href="/staff">Review vacancies</a>@elseif ($reviewer)<a class="button" href="/portal/manage-jobs">Manage vacancies</a>@else<a class="button" href="/portal/recommendations">See job matches</a>@endif</section>@endif
@foreach ($rows as $a)<article class="card workflow-application"><header><div><span class="workflow-chip">{{ $a->status }}</span><h2>{{ $a->job_title }}</h2><p>@if ($reviewer && $a->candidate_user_id)<a href="/portal/candidates/{{ $a->candidate_user_id }}">{{ $a->candidate_name }}</a>@else{{ $a->candidate_name }}@endif · Submitted {{ $a->created_at?->format('d M Y') }}</p>@if ($a->academic_status)@include('partials.verify-badge', ['status' => $a->academic_status])@endif</div>@if ($a->conversation_id)<a class="button outline" href="/portal/inbox/{{ $a->conversation_id }}">Conversation ↗</a>@endif</header>@if (trim((string) $a->cover_note) !== '')<details><summary>Application note</summary><p class="preserve-lines">{{ $a->cover_note }}</p></details>@endif
@if (trim((string) $a->resume_text) !== '')<details><summary>Candidate-shared resume text</summary><p class="preserve-lines">{{ $a->resume_text }}</p></details>@endif
@if (! $staff && ! in_array($a->status, ['Hired', 'Rejected', 'Withdrawn'], true))<form method="post" action="/portal/applications/{{ $a->id }}/status" class="workflow-status-form">@csrf
@if ($reviewer)<label>Next step<select name="status" required><option value="">Choose next status</option>@foreach ($transitions[$a->status] ?? [] as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select></label><label>Message to candidate (optional)<input name="note" maxlength="2000" placeholder="Add the next practical step"></label><button class="button">Update status</button>
@else<input type="hidden" name="status" value="Withdrawn"><button class="button outline" data-confirm-action="Withdraw this application? This cannot be undone.">Withdraw application</button>@endif
</form>@endif</article>@endforeach

@if ($external)
    <section class="apps25-external" aria-labelledby="apps25-external-title">
    <div class="apps25-heading"><div><p class="eyebrow">EXTERNAL OPPORTUNITIES</p><h2 id="apps25-external-title">Your application plan</h2></div></div>
    <p class="apps25-note">Planned jobs are not submitted. Apply on the source website, then confirm your submission here. External submissions are self-reported, not employer decisions.</p>
    @if ($external['error'])<p role="status">{{ $external['error'] }}</p>@endif
    <div class="apps25-plans">
    @foreach ($external['plans'] as $plan)
        <article class="card apps25-plan">
            <div class="apps25-plan-top">
                <span class="apps25-company-icon" aria-hidden="true">{{ jm_icon('briefcase') }}</span>
                <div class="apps25-plan-info"><h3>{{ $plan['title'] }}</h3><p>{{ $plan['company'] }} · {{ $plan['location'] }}</p><small>Added {{ \Illuminate\Support\Carbon::parse($plan['created_at'])->format('d M Y') }} · Source: Remotive</small></div>
                <span class="apps25-state {{ $plan['status'] === 'Planned' ? 'is-planned' : 'is-reported' }}">{{ $plan['status'] }}</span>
            </div>
            <div class="apps25-plan-actions"><a class="button outline" href="{{ $plan['url'] }}" target="_blank" rel="noopener noreferrer">Open application website ↗</a></div>
            @if ($plan['status'] === 'Planned')
                <details class="apps25-confirm"><summary>Update my tracker</summary>
                    <form method="post" action="/portal/applications/external/{{ $plan['job_id'] }}/applied">
                        @csrf
                        <label class="apps25-check"><input type="checkbox" name="confirmed" value="true" required><span>I have submitted my application on the external website.</span></label>
                        <button class="button">Update my tracker</button>
                    </form>
                </details>
            @else<p class="apps25-reported">External status marked by you. This does not confirm an employer decision.</p>@endif
        </article>
    @endforeach
    </div>
    </section>
@endif
</div>
@endsection
