@extends('layouts.app')
@section('title', 'Users')
@section('content')
<h1>User accounts</h1>
<form class="card" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap">
    <div style="flex:2;min-width:200px"><label for="q">Search</label><input id="q" type="search" name="q" value="{{ request('q') }}"></div>
    <div style="flex:1;min-width:150px"><label for="role">Role</label><select id="role" name="role"><option value="">All</option>@foreach ($roles as $r)<option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>@endforeach</select></div>
    <button class="btn">Filter</button>
</form>
<div class="card">
<table>
    <thead><tr><th>Name</th><th>Role</th><th>RA 10173 consent</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @foreach ($users as $u)
        <tr>
            <td>{{ $u->name }}<div class="small muted">{{ $u->email }} {{ $u->company_name ? '· '.$u->company_name : '' }}</div></td>
            <td>{{ $u->role->label() }}</td>
            <td class="small">{{ $u->privacy_consent_at?->format('M d, Y g:i A') ?? 'Not recorded' }}</td>
            <td><span @class(['badge', 'b-ok' => $u->is_active, 'b-bad' => ! $u->is_active])>{{ $u->is_active ? 'Active' : 'Deactivated' }}</span></td>
            <td>@unless ($u->is(auth()->user()))<form method="POST" action="{{ route('admin.users.toggle', $u) }}">@csrf<button class="btn btn-sm btn-ghost">{{ $u->is_active ? 'Deactivate' : 'Reactivate' }}</button></form>@endunless</td>
        </tr>
    @endforeach
    </tbody>
</table>
{{ $users->links('partials.pager') }}
</div>
@endsection
