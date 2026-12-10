@extends('layouts.app')
@section('title', 'Skills catalog')
@section('portal', '1')
@section('content')
@php $categories = \App\Http\Controllers\SkillCatalogController::CATEGORIES; @endphp
<section class="workflow-hero jm54-banner"><div class="jm54-copy"><div><p class="eyebrow">Placement office</p><h1>Skills catalog</h1><p>Resumes are scanned for these skill names, and employers choose required skills from this list. Use the wording that appears in resumes.</p></div><a class="button outline" href="/staff">Staff workspace →</a></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></section>

@if ($skills->isEmpty())
    <section class="card guide-section">
        <h2>The catalog is empty</h2>
        <p>Without skills, uploaded resumes link no skills and vacancies cannot list required skills. Start with the starter set, then edit it to fit WCC programs.</p>
        <form method="post" action="/staff/skills/starter">@csrf<button class="button">Add {{ $starterCount }} starter skills</button></form>
    </section>
@endif

<section class="card guide-section">
    <h2>Add a skill</h2>
    <form method="post" action="/staff/skills">@csrf
        <div class="csharp-form-grid">
            <label>Skill name<input name="name" maxlength="100" required placeholder="e.g. Front Office Operations"></label>
            <label>Category<select name="category">@foreach ($categories as $category)<option value="{{ $category }}">{{ $category }}</option>@endforeach</select></label>
        </div>
        <label>Description (optional)<input name="description" maxlength="500"></label>
        <button class="button">Add skill</button>
    </form>
</section>

<section class="card guide-section">
    <div class="workflow-list-heading"><h2>Catalog</h2><span class="workflow-chip">{{ $skills->count() }} skills</span></div>
    @if ($skills->isNotEmpty())
        <form method="get" action="/staff/skills" class="search-bar"><label class="sr-only" for="skill-q">Search skills</label><input id="skill-q" name="q" value="{{ $query }}" placeholder="Search skills"><button class="button outline">Search</button></form>
        @if ($missingStarter)
            <form method="post" action="/staff/skills/starter">@csrf<button class="button outline">Add missing starter skills</button></form>
        @endif
    @endif
    @if ($skills->isNotEmpty() && $shown->isEmpty())<p>No skills match this search.</p>@endif
    @foreach ($shown as $skill)
        <div class="skill-catalog-row">
            <div>
                <strong>{{ $skill->name }}</strong> <span class="badge">{{ $skill->category }}</span>
                @if (trim((string) $skill->description) !== '')<p>{{ $skill->description }}</p>@endif
                <details><summary>Edit</summary>
                    <form method="post" action="/staff/skills/{{ $skill->id }}/edit">@csrf
                        <label>Skill name<input name="name" value="{{ $skill->name }}" maxlength="100" required></label>
                        <label>Category<select name="category">@foreach ($categories as $category)<option value="{{ $category }}" @selected($skill->category === $category)>{{ $category }}</option>@endforeach</select></label>
                        <label>Description<input name="description" value="{{ $skill->description }}" maxlength="500"></label>
                        <button class="button outline">Save changes</button>
                    </form>
                </details>
            </div>
            <div class="skill-catalog-actions">
                <form method="post" action="/staff/skills/{{ $skill->id }}/remove">@csrf<button class="button outline" data-confirm-action="Remove {{ $skill->name }}? It is also removed from every student profile and vacancy that uses it.">Remove</button></form>
            </div>
        </div>
    @endforeach
</section>
@endsection
