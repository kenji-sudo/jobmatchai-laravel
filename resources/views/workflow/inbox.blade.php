@extends('layouts.app')
@section('title', 'Inbox')
@section('portal', '1')
@section('content')
@php $current = fn ($k, $s) => $kind === $k && $status === $s ? 'aria-current=page' : ''; @endphp
<div class="inbox26">
<section class="in26-hero jm54-banner"><div class="jm54-copy"><div><p class="in26-kicker">WCC · CAREER MESSENGER</p><h1>Messages, updates, and opportunities</h1><p>Stay connected with employers, the Placement Office and Jay-Jay.</p><a class="in26-gold" href="/portal/contact-placement">Contact the Placement Office</a></div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></section>
<div class="in26-grid">
<section class="in26-panel in26-list"><header><h2>Conversations <span class="in26-count">{{ $rows->count() }}</span></h2><form method="get" class="workflow-search"><label for="conversation-search">Search conversations</label><input id="conversation-search" type="search" placeholder="Search subjects…" data-thread-search></form><nav class="in26-tabs" aria-label="Filter conversations">
<a href="/portal/inbox" {{ $current(null, null) }}>All</a><a href="/portal/inbox?kind=Recruitment" {{ $current('Recruitment', null) }}>Applications</a><a href="/portal/inbox?kind=Support" {{ $current('Support', null) }}>Placement Office</a><a href="/portal/inbox?status=Open" {{ $current(null, 'Open') }}>Open</a><a href="/portal/inbox?status=Resolved" {{ $current(null, 'Resolved') }}>Resolved</a></nav></header>
<a class="in26-shortcut" href="/portal/assistant"><span class="in26-avatar">✦</span><span><strong>Jay-Jay</strong><small>Open AI career assistant</small></span><span aria-hidden="true">›</span></a>
@if ($rows->isEmpty())<div class="in26-list-empty"><strong>Nothing here yet.</strong><p>No conversations in this view. Start a support request or browse opportunities.</p></div>@endif
@foreach ($rows as $t)<a class="workflow-thread-link in26-row" href="/portal/inbox/{{ $t->Id }}" data-thread-title="{{ mb_strtolower($t->Subject) }}"><span class="in26-avatar" aria-hidden="true">{{ $t->Kind === 'Support' ? 'WCC' : 'JOB' }}</span><span class="in26-row-text"><strong>{{ $t->Subject }}</strong><small>{{ $t->Kind === 'Support' ? 'Placement Office' : 'Application' }} · {{ $t->Status }}</small><time datetime="{{ $t->UpdatedAt?->toIso8601String() }}" title="{{ \App\Support\Labels::exact($t->UpdatedAt) }}">{{ \App\Support\Labels::ago($t->UpdatedAt) }}</time></span></a>@endforeach
</section>
<section class="in26-panel in26-center"><header class="in26-panel-header"><span class="in26-avatar">✉</span><div><h2>Career messages</h2><small>Private conversations</small></div></header><div class="in26-welcome"><div class="in26-cat" data-robot-state="idle">{{ jm_robot() }}</div><h2>Select a conversation</h2><p>Read replies, follow recruitment updates or ask the Placement Office for assistance.</p><a class="button" href="/portal/contact-placement">Message the Placement Office</a><a href="/portal/applications">View my applications →</a></div><div class="in26-foot">Select a conversation to write a reply.</div></section>
<aside class="in26-panel in26-rail">@include('partials.inbox-career-tools')</aside>
</div></div>
@endsection
