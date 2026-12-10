@extends('layouts.app')
@section('title', $resume->original_filename)
@section('content')
<h1>{{ $resume->original_filename }} @if ($resume->is_primary)<span class="badge b-gold">Primary</span>@endif</h1>
<p><a class="btn btn-sm btn-ghost" href="{{ route('seeker.resumes.download', $resume) }}">Download original</a>
   <span class="small muted">Embedding: {{ $resume->embedding_model ?? 'pending' }}</span></p>
@if ($resume->processing_error)<div class="alert alert-bad">{{ $resume->processing_error }}</div>@endif
<div class="card">
    <h3>Skills mapped to the Skills Ontology ({{ $resume->skills->count() }})</h3>
    <div class="chips">
        @forelse ($resume->skills->sortBy('canonical_name') as $s)
            <span class="chip" title="Found in: {{ $s->pivot->source_section }} · proficiency {{ $s->pivot->proficiency_level }}/5">{{ $s->canonical_name }} <span class="muted">· {{ $s->category->label() }}</span></span>
        @empty
            <span class="muted">No ontology skills were detected. Add a clear "Skills" section to your resume.</span>
        @endforelse
    </div>
</div>
<div class="grid g2">
    <div class="card"><h3>What employers see first (masked)</h3><pre class="resume">{{ $resume->anonymized_text }}</pre></div>
    <div class="card"><h3>Extracted text (private)</h3><pre class="resume">{{ $resume->extracted_text }}</pre></div>
</div>
@endsection
