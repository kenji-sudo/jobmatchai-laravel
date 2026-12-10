@extends('layouts.app')
@section('title', 'Applications')
@section('content')
<h1>My applications</h1>
<div class="card">
<table>
    <thead><tr><th>Vacancy</th><th>Resume version</th><th>Status</th><th>Identity</th><th></th></tr></thead>
    <tbody>
    @forelse ($applications as $a)
        <tr>
            <td><a href="{{ route('jobs.show', $a->jobPosting) }}">{{ $a->jobPosting->title }}</a><div class="small muted">{{ $a->jobPosting->employer->company_name }} · {{ $a->created_at->format('M d, Y') }}</div></td>
            <td class="small">{{ $a->resume->original_filename }}</td>
            <td><span @class(['badge', 'b-ok' => $a->status->value === 'interview_requested', 'b-bad' => $a->status->value === 'withdrawn'])>{{ $a->status->label() }}</span></td>
            <td class="small">
                @if ($a->is_identity_unmasked)
                    <span class="badge b-gold">Shared {{ $a->unmask_approved_at->format('M d, Y') }}</span>
                @elseif ($a->isUnmaskPending())
                    <div><strong>Interview request</strong> received {{ $a->unmask_requested_at->format('M d, Y') }}. Share your name and contact details?</div>
                    <form method="POST" action="{{ route('seeker.applications.unmask.approve', $a) }}" class="inline">@csrf<button class="btn btn-sm">Approve</button></form>
                    <form method="POST" action="{{ route('seeker.applications.unmask.decline', $a) }}" class="inline">@csrf<button class="btn btn-sm btn-ghost">Decline</button></form>
                @else
                    <span class="badge">Masked</span>
                @endif
            </td>
            <td>
                @if ($a->status->value !== 'withdrawn')
                    <form method="POST" action="{{ route('seeker.applications.withdraw', $a) }}" onsubmit="return confirm('Withdraw this application?')">@csrf<button class="btn btn-sm btn-ghost">Withdraw</button></form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">No applications yet. <a href="{{ route('seeker.recommendations') }}">See your recommendations</a>.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
