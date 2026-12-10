@extends('layouts.app')
@section('title', 'Recommendations')
@section('content')
<h1>Ranked job recommendations</h1>
<p class="muted">Based on your primary resume <strong>{{ $resume->original_filename }}</strong>. Open any match to see the full explanation.</p>
@forelse ($ranked as $m)
    @component('partials.job-card', ['job' => $m->jobPosting, 'score' => $m->rf_match_score])
        @if ($m->missing_skills_summary)<p class="small" style="color:var(--bad)">{{ $m->missing_skills_summary }}</p>@endif
        <a class="btn btn-sm btn-ghost" href="{{ route('seeker.match', $m->jobPosting) }}">Why this score?</a>
    @endcomponent
@empty
    <div class="card muted">No open vacancies right now.</div>
@endforelse
@endsection
