@extends('layouts.app')
@section('title', 'Jobs')
@section('content')
<h1>Explore vacancies</h1>
<form class="card" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
    <div style="flex:2;min-width:220px"><label for="q">Search</label><input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Title, description or location"></div>
    <div style="flex:1;min-width:160px"><label for="type">Type</label>
        <select id="type" name="type"><option value="">All types</option>
            @foreach ($types as $t)<option value="{{ $t->value }}" @selected(request('type') === $t->value)>{{ $t->label() }}</option>@endforeach
        </select></div>
    <button class="btn">Search</button>
</form>
@forelse ($jobs as $job)
    @include('partials.job-card', ['job' => $job])
@empty
    <div class="card muted">No vacancies match your search.</div>
@endforelse
{{ $jobs->links('partials.pager') }}
@endsection
