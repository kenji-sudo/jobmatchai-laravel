@extends('layouts.app')
@section('title', $job->exists ? 'Edit vacancy' : 'Post a job')
@section('content')
<h1>{{ $job->exists ? 'Edit vacancy' : (auth()->user()->role === \App\Enums\UserRole::Admin ? 'Encode a vacancy (Career Center)' : 'Post a job') }}</h1>
<p class="muted small">Fields marked <span style="color:var(--bad)">*</span> are required.</p>
<form method="POST" action="{{ $job->exists ? route('employer.jobs.update', $job) : route('employer.jobs.store') }}" novalidate>
    @csrf @if ($job->exists) @method('PUT') @endif
    <div class="card">
        @if ($companies->isNotEmpty() && ! $job->exists)
            <label for="employer_id" class="req">Company</label>
            <select id="employer_id" name="employer_id" @class(['is-invalid' => $errors->has('employer_id')])>
                <option value="">Select company</option>
                @foreach ($companies as $c)<option value="{{ $c->id }}" @selected((int) old('employer_id', $job->employer_id) === $c->id)>{{ $c->company_name }}</option>@endforeach
            </select>
            @include('partials.error', ['f' => 'employer_id'])
            <div class="small muted">Company not listed? <a href="{{ route('admin.companies') }}">Add it first</a>.</div>
        @elseif ($job->exists && auth()->user()->role === \App\Enums\UserRole::Admin)
            <p><strong>Company:</strong> {{ $job->employer->company_name }}</p>
        @endif

        <label for="title" class="req">Job title</label>
        <input id="title" type="text" name="title" maxlength="150" value="{{ old('title', $job->title) }}" @class(['is-invalid' => $errors->has('title')])>
        @include('partials.error', ['f' => 'title'])

        <label for="description" class="req">Description and responsibilities</label>
        <textarea id="description" name="description" style="min-height:170px" @class(['is-invalid' => $errors->has('description')])>{{ old('description', $job->description) }}</textarea>
        @include('partials.error', ['f' => 'description'])

        <div class="grid g3">
            <div><label for="employment_type" class="req">Employment type</label>
                <select id="employment_type" name="employment_type" @class(['is-invalid' => $errors->has('employment_type')])>@foreach ($types as $t)<option value="{{ $t->value }}" @selected(old('employment_type', $job->employment_type?->value) === $t->value)>{{ $t->label() }}</option>@endforeach</select>
                @include('partials.error', ['f' => 'employment_type'])</div>
            <div><label for="location" class="req">Work location</label>
                <input id="location" type="text" name="location" value="{{ old('location', $job->location) }}" @class(['is-invalid' => $errors->has('location')])>
                @include('partials.error', ['f' => 'location'])</div>
            <div><label for="deadline" class="req">Application deadline</label>
                <input id="deadline" type="date" name="deadline" min="{{ today()->toDateString() }}" value="{{ old('deadline', $job->deadline?->toDateString()) }}" @class(['is-invalid' => $errors->has('deadline')])>
                @include('partials.error', ['f' => 'deadline'])</div>
            <div><label for="min_experience_years">Minimum experience (years)</label>
                <input id="min_experience_years" type="number" step="0.5" min="0" name="min_experience_years" value="{{ old('min_experience_years', $job->min_experience_years ?? 0) }}" @class(['is-invalid' => $errors->has('min_experience_years')])>
                @include('partials.error', ['f' => 'min_experience_years'])</div>
            <div style="grid-column:span 2"><label for="salary_benefits">Salary / benefits</label>
                <input id="salary_benefits" type="text" name="salary_benefits" placeholder="e.g. ₱20,000–₱25,000 monthly, HMO" value="{{ old('salary_benefits', $job->salary_benefits) }}" @class(['is-invalid' => $errors->has('salary_benefits')])>
                @include('partials.error', ['f' => 'salary_benefits'])</div>
        </div>

        <label>Target academic programs <span class="small muted">(leave empty if any program is fine)</span></label>
        <div class="skillgrid">
            @foreach ($programs as $p)
                <label class="check row"><input type="checkbox" name="target_programs[]" value="{{ $p }}" @checked(in_array($p, old('target_programs', $job->target_programs ?? []), true))> {{ $p }}</label>
            @endforeach
        </div>
    </div>

    <div @class(['card', 'is-invalid' => $errors->has('skills') || $errors->has('skills.*')]) id="skills-card">
        <h3 class="req">Required skills</h3>
        <p class="small muted">Tick at least one skill and set it to <strong>Required</strong>. Use <em>Preferred</em> for nice-to-have skills. Priority: 1 = low, 5 = critical.
            <button type="button" class="btn btn-sm btn-ghost" onclick="suggestSkills()">Suggest from description</button> <span id="suggest-msg" class="small"></span></p>
        @include('partials.error', ['f' => 'skills'])
        @foreach ($categories as $cat)
            <h4>{{ $cat->label() }}{{ $cat->value === 'certification' ? 's' : ' skills' }}</h4>
            <div class="skillgrid">
                @foreach ($skillsByCategory[$cat->value] ?? [] as $s)
                    @php($sel = $selected->get($s->id))
                    <div class="row">
                        <input type="hidden" name="skills[{{ $s->id }}][id]" value="{{ $s->id }}">
                        <input type="checkbox" id="sk{{ $s->id }}" name="skills[{{ $s->id }}][selected]" value="1" data-skill="{{ $s->id }}" @checked(old("skills.{$s->id}.selected", $sel !== null))>
                        <label for="sk{{ $s->id }}" style="margin:0;font-weight:400;flex:1">{{ $s->canonical_name }}</label>
                        <select name="skills[{{ $s->id }}][required]" title="Required or preferred"><option value="1" @selected((string) old("skills.{$s->id}.required", (int) ($sel?->pivot->is_required ?? 1)) === '1')>Required</option><option value="0" @selected((string) old("skills.{$s->id}.required", (int) ($sel?->pivot->is_required ?? 1)) === '0')>Preferred</option></select>
                        <select name="skills[{{ $s->id }}][weight]" title="Priority">@for ($w = 1; $w <= 5; $w++)<option @selected((int) old("skills.{$s->id}.weight", $sel?->pivot->priority_weight ?? 3) === $w)>{{ $w }}</option>@endfor</select>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
    <button class="btn btn-gold">{{ $job->exists ? 'Save vacancy' : (auth()->user()->role === \App\Enums\UserRole::Admin ? 'Publish vacancy' : 'Submit for approval') }}</button>
</form>
@push('scripts')
<script>
async function suggestSkills() {
    const res = await fetch(@json(route('employer.skills.suggest')), {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content},
        body: JSON.stringify({text: document.getElementById('title').value + '\n' + document.getElementById('description').value}),
    });
    const skills = await res.json();
    skills.forEach(s => { const box = document.querySelector(`[data-skill="${s.id}"]`); if (box) box.checked = true; });
    document.getElementById('suggest-msg').textContent = skills.length ? `Selected ${skills.length}: ${skills.map(s => s.name).join(', ')}` : 'No ontology skills found in the text.';
}
</script>
@endpush
@endsection
