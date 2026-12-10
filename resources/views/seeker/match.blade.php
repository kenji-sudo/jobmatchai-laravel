@extends('layouts.app')
@section('title', 'Match explanation')
@section('content')
<div class="card job">
    @include('partials.score', ['value' => $score->rf_match_score])
    <div>
        <h1 style="margin:0">{{ $job->title }}</h1>
        <div class="muted">{{ $job->employer->company_name }} · compared with {{ $resume->original_filename }}</div>
    </div>
</div>
<div class="grid g2">
    <div class="card">
        <h3>Score breakdown (explainable AI)</h3>
        @include('partials.xai', ['contributions' => $score->shap_feature_weights])
    </div>
    <div class="card">
        <h3>Matched skills</h3>
        <div class="chips">@forelse ($detail['matched'] as $s)<span class="chip ok">✓ {{ $s }}</span>@empty<span class="muted">None yet</span>@endforelse</div>
        <h3 style="margin-top:20px">Skill gaps to work on</h3>
        <div class="chips">@forelse ($detail['missing'] as $s)<span class="chip miss">{{ $s }}</span>@empty<span class="muted">No gaps — you meet every listed skill.</span>@endforelse</div>
        <p class="small muted" style="margin-top:16px">Tip: if you have a missing skill but it is not detected, describe it explicitly in your resume (e.g. in a Skills section) and upload a new version.</p>
        <a class="btn btn-gold" href="{{ route('jobs.show', $job) }}">View vacancy &amp; apply</a>
    </div>
</div>
@endsection
