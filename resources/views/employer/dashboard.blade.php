@extends('layouts.app')
@section('title', 'My vacancies')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center">
    <h1>{{ auth()->user()->company_name }} · Vacancies</h1>
    <a class="btn btn-gold" href="{{ route('employer.jobs.create') }}">Post a job</a>
</div>
<div class="card">
<table>
    <thead><tr><th>Vacancy</th><th>Status</th><th>Applicants</th><th>Deadline</th><th></th></tr></thead>
    <tbody>
    @forelse ($jobs as $job)
        <tr>
            <td><a href="{{ route('jobs.show', $job) }}">{{ $job->title }}</a><div class="small muted">{{ $job->employment_type->label() }} · {{ $job->location }}</div></td>
            <td><span @class(['badge', 'b-ok' => $job->status->value === 'approved', 'b-warn' => $job->status->value === 'pending', 'b-bad' => $job->status->value === 'closed'])>{{ $job->status->label() }}</span></td>
            <td><a href="{{ route('employer.applicants', $job) }}">{{ $job->active_applications_count }} ranked</a></td>
            <td class="small">{{ $job->deadline?->format('M d, Y') ?? '—' }}</td>
            <td style="white-space:nowrap">
                <a class="btn btn-sm btn-ghost" href="{{ route('employer.jobs.edit', $job) }}">Edit</a>
                <form method="POST" action="{{ route('employer.jobs.toggle', $job) }}" class="inline">@csrf<button class="btn btn-sm btn-ghost">{{ $job->status->value === 'closed' ? 'Reopen' : 'Close' }}</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">No vacancies yet.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<p class="small muted">New and edited vacancies are reviewed by an administrator before they are published.</p>
@endsection
