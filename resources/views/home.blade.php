@extends('layouts.app')
@section('title', 'Home')
@section('content')
<section class="hero">
    <h1>Your future starts with the <span class="accent">right opportunity.</span></h1>
    <p>JobMatchAI matches WCC-QC graduating students and alumni with vacancies using resume analytics, a shared skills ontology and explainable AI — and shows you exactly which skills matched and which ones are still missing.</p>
    <form action="{{ route('jobs.index') }}" style="display:flex;gap:8px;max-width:560px">
        <input type="search" name="q" placeholder="Job title, skill or location">
        <button class="btn btn-gold">Find jobs</button>
    </form>
</section>
<div class="grid g3">
    <div class="card"><div class="stat">{{ $stats['jobs'] }}</div><div class="muted">open vacancies</div></div>
    <div class="card"><div class="stat">{{ $stats['employers'] }}</div><div class="muted">participating employers</div></div>
    <div class="card"><div class="stat">{{ $stats['seekers'] }}</div><div class="muted">registered job seekers</div></div>
</div>
<h2>How it works</h2>
<div class="grid g4">
    <div class="card"><strong>1. Upload</strong><p class="small muted">Text-based PDF or DOCX resume. Your name, email, phone and address are masked for early screening.</p></div>
    <div class="card"><strong>2. Normalize</strong><p class="small muted">Skills are mapped to one Skills Ontology so "JS" and "JavaScript" count as the same skill.</p></div>
    <div class="card"><strong>3. Match</strong><p class="small muted">Skills, program, experience, certifications and semantic similarity produce a ranked score.</p></div>
    <div class="card"><strong>4. Understand</strong><p class="small muted">See each criterion's contribution and your missing skills before you apply.</p></div>
</div>
<h2>Latest vacancies</h2>
@forelse ($jobs as $job)
    @include('partials.job-card', ['job' => $job])
@empty
    <div class="card muted">No vacancies are open yet.</div>
@endforelse
@endsection
