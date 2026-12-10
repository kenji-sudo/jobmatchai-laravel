@extends('layouts.app')
@section('title', 'Vacancies')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center">
    <h1>All vacancies</h1>
    <a class="btn btn-gold" href="{{ route('employer.jobs.create') }}">Encode a vacancy</a>
</div>
<form class="card" style="display:flex;gap:10px;align-items:end">
    <div style="min-width:200px"><label for="status">Status</label><select id="status" name="status"><option value="">All</option>@foreach ($statuses as $st)<option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>@endforeach</select></div>
    <button class="btn">Filter</button>
</form>
<div class="card">
<table>
    <thead><tr><th>Vacancy</th><th>Encoded by</th><th>Status</th><th>Applicants</th><th></th></tr></thead>
    <tbody>
    @forelse ($jobs as $job)
        <tr>
            <td><a href="{{ route('jobs.show', $job) }}">{{ $job->title }}</a><div class="small muted">{{ $job->employer->company_name }}</div></td>
            <td class="small">{{ $job->poster ? 'Career Center' : 'Employer' }}</td>
            <td><span @class(['badge', 'b-ok' => $job->status->value === 'approved', 'b-warn' => $job->status->value === 'pending', 'b-bad' => $job->status->value === 'closed'])>{{ $job->status->label() }}</span></td>
            <td><a href="{{ route('employer.applicants', $job) }}">{{ $job->applications_count }}</a></td>
            <td style="white-space:nowrap">
                <a class="btn btn-sm btn-ghost" href="{{ route('employer.jobs.edit', $job) }}">Edit</a>
                @if ($job->status->value === 'pending')<form method="POST" action="{{ route('admin.jobs.approve', $job) }}" class="inline">@csrf<button class="btn btn-sm">Approve</button></form>@endif
                <form method="POST" action="{{ route('employer.jobs.toggle', $job) }}" class="inline">@csrf<button class="btn btn-sm btn-ghost">{{ $job->status->value === 'closed' ? 'Reopen' : 'Close' }}</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">No vacancies.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $jobs->links('partials.pager') }}
</div>
@endsection
