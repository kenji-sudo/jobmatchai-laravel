@extends('layouts.app')
@section('title', 'Administration')
@section('content')
<h1>Platform overview</h1>
<div class="grid g4">
    @foreach ($counts as $label => $n)<div class="card"><div class="stat">{{ $n }}</div><div class="muted small">{{ $label }}</div></div>@endforeach
</div>
<h2>Vacancies awaiting approval</h2>
@forelse ($pending as $job)
    <div class="card">
        <h3 style="margin-bottom:2px"><a href="{{ route('jobs.show', $job) }}">{{ $job->title }}</a></h3>
        <div class="small muted">{{ $job->employer->company_name }} ({{ $job->employer->email }}) · submitted {{ $job->updated_at->diffForHumans() }}</div>
        <p class="small">{{ \Illuminate\Support\Str::limit($job->description, 260) }}</p>
        <div class="chips" style="margin-bottom:10px">@foreach ($job->skills as $s)<span class="chip">{{ $s->canonical_name }}</span>@endforeach</div>
        <form method="POST" action="{{ route('admin.jobs.approve', $job) }}" class="inline">@csrf<button class="btn btn-sm">Approve &amp; publish</button></form>
        <form method="POST" action="{{ route('admin.jobs.reject', $job) }}" class="inline">@csrf<button class="btn btn-sm btn-danger">Reject</button></form>
    </div>
@empty
    <div class="card muted">Nothing to review.</div>
@endforelse
@endsection
