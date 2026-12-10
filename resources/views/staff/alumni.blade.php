@extends('layouts.app')
@section('title', 'Alumni directory')
@section('portal', '1')
@section('content')
<section class="workflow-hero jm54-banner"><div class="jm54-copy"><div><p class="eyebrow">Administration</p><h1>Alumni records</h1><p>Graduation and career details provided by alumni.</p></div><a class="button outline" href="/staff">Staff workspace</a></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></section><section class="card guide-section"><h2>{{ $rows->count() }} alumni profiles</h2>@if ($rows->isEmpty())<p>No alumni profiles recorded yet.</p>@endif @foreach ($rows as $row)<article class="workflow-review-row"><div><h3>{{ $names[(string) $row->user_id] ?? 'Alumni profile' }}</h3><p>{{ $row->program }} · Class of {{ $row->graduation_year ? \Illuminate\Support\Carbon::parse($row->graduation_year)->year : '' }}</p><p>{{ $row->current_position }} · {{ $row->current_employer }}</p><p>{{ $row->SkillsSummary }}</p></div></article>@endforeach</section>
@endsection
