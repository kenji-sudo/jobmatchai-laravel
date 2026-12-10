@extends('layouts.app')
@section('title', 'Portfolio')
@section('content')
<h1>My portfolio</h1>
<p class="muted">Showcase capstone projects, internship outputs and other work. Employers see titles and descriptions; links are shared only after you approve an interview request, because links can reveal your identity.</p>
<div class="card">
    <h3>{{ $edit ? 'Edit portfolio item' : 'Add a portfolio item' }}</h3>
    <form method="POST" action="{{ $edit ? route('seeker.portfolio.update', $edit) : route('seeker.portfolio.store') }}" novalidate>
        @csrf @if ($edit) @method('PUT') @endif
        <div class="grid g3">
            <div><label for="title" class="req">Title</label><input id="title" type="text" name="title" maxlength="150" value="{{ old('title', $edit?->title) }}" @class(['is-invalid' => $errors->has('title')])>@include('partials.error', ['f' => 'title'])</div>
            <div><label for="project_type" class="req">Type</label>
                <select id="project_type" name="project_type" @class(['is-invalid' => $errors->has('project_type')])><option value="">Select type</option>
                    @foreach ($types as $t)<option @selected(old('project_type', $edit?->project_type) === $t)>{{ $t }}</option>@endforeach</select>@include('partials.error', ['f' => 'project_type'])</div>
            <div><label for="year">Year</label><input id="year" type="number" name="year" min="1990" max="{{ now()->year }}" value="{{ old('year', $edit?->year) }}" @class(['is-invalid' => $errors->has('year')])>@include('partials.error', ['f' => 'year'])</div>
        </div>
        <label for="description" class="req">Description</label>
        <textarea id="description" name="description" maxlength="2000" placeholder="What you built, your role, tools and skills used, results." @class(['is-invalid' => $errors->has('description')])>{{ old('description', $edit?->description) }}</textarea>
        @include('partials.error', ['f' => 'description'])
        <label for="url">Link (GitHub, Behance, Google Drive, website)</label>
        <input id="url" type="text" name="url" placeholder="https://" value="{{ old('url', $edit?->url) }}" @class(['is-invalid' => $errors->has('url')])>@include('partials.error', ['f' => 'url'])
        <p><button class="btn btn-gold">Save</button> @if ($edit)<a href="{{ route('seeker.portfolio') }}">Cancel</a>@endif</p>
    </form>
</div>
@forelse ($items as $item)
    <div class="card">
        <span class="badge">{{ $item->project_type }}</span> @if ($item->year)<span class="small muted">{{ $item->year }}</span>@endif
        <h3 style="margin:6px 0">{{ $item->title }}</h3>
        <p class="small" style="white-space:pre-line">{{ $item->description }}</p>
        @if ($item->url)<p class="small"><a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer">{{ $item->url }}</a></p>@endif
        <a class="btn btn-sm btn-ghost" href="{{ route('seeker.portfolio', ['edit' => $item->id]) }}">Edit</a>
        <form method="POST" action="{{ route('seeker.portfolio.destroy', $item) }}" class="inline" onsubmit="return confirm('Remove this portfolio item?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Delete</button></form>
    </div>
@empty
    <div class="card muted">No portfolio items yet.</div>
@endforelse
@endsection
