@extends('layouts.app')
@section('title', 'Skills Ontology')
@section('content')
<h1>Skills Ontology</h1>
<div class="card">
    <h3>{{ $edit ? 'Edit '.$edit->canonical_name : 'Add a skill' }}</h3>
    <form method="POST" action="{{ $edit ? route('admin.skills.update', $edit) : route('admin.skills.store') }}">
        @csrf @if ($edit) @method('PUT') @endif
        <div class="grid g3">
            <div><label for="canonical_name">Canonical name</label><input id="canonical_name" type="text" name="canonical_name" value="{{ old('canonical_name', $edit?->canonical_name) }}" required></div>
            <div><label for="category">Category</label><select id="category" name="category">@foreach ($categories as $c)<option value="{{ $c->value }}" @selected(old('category', $edit?->category->value) === $c->value)>{{ $c->label() }}</option>@endforeach</select></div>
            <div><label for="aliases">Aliases (comma-separated)</label><input id="aliases" type="text" name="aliases" value="{{ old('aliases', implode(', ', $edit?->aliases ?? [])) }}" placeholder="JS, ECMAScript"></div>
        </div>
        <label for="description">Description</label><input id="description" type="text" name="description" value="{{ old('description', $edit?->description) }}">
        <p><button class="btn">Save</button> @if ($edit)<a href="{{ route('admin.skills') }}">Cancel</a>@endif</p>
    </form>
</div>
<form class="card" style="display:flex;gap:10px"><input type="search" name="q" value="{{ request('q') }}" placeholder="Search skills"><button class="btn">Search</button></form>
<div class="card">
<table>
    <thead><tr><th>Skill</th><th>Category</th><th>Aliases</th><th></th></tr></thead>
    <tbody>
    @foreach ($skills as $s)
        <tr>
            <td><strong>{{ $s->canonical_name }}</strong></td>
            <td>{{ $s->category->label() }}</td>
            <td class="small">{{ implode(', ', $s->aliases ?? []) }}</td>
            <td style="white-space:nowrap"><a class="btn btn-sm btn-ghost" href="{{ route('admin.skills', ['edit' => $s->id]) }}">Edit</a>
                <form method="POST" action="{{ route('admin.skills.destroy', $s) }}" class="inline" onsubmit="return confirm('Remove this skill? It will be unlinked from resumes and vacancies.')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Delete</button></form></td>
        </tr>
    @endforeach
    </tbody>
</table>
{{ $skills->links('partials.pager') }}
</div>
@endsection
