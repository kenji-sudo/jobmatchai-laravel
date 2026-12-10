@extends('layouts.app')
@section('title', 'Feed reports')
@section('portal', '1')
@section('content')
<header class="page-head jm54-banner"><div class="jm54-copy"><div>
        <p class="eyebrow">Placement office</p>
        <h1>Feed reports</h1>
        <p>Posts appear immediately, so check reports promptly. Hiding removes the content from the feed; dismissing keeps it visible.</p>
    </div>
    <div class="page-actions"><a class="button outline" href="/feed">Open feed</a></div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>
<section class="card guide-section">
    <div class="workflow-list-heading"><h2>Open reports</h2><span class="workflow-chip">{{ $reports->count() }}</span></div>
    @if ($reports->isEmpty())<p>No open reports. Reported posts and comments will appear here.</p>@endif
    @foreach ($reports as $report)
        <div class="report-row">
            <div>
                <p class="post-sub">{{ $report->comment_id ? 'Comment' : 'Post' }} by <strong>{{ $report->author }}</strong> · reported <time datetime="{{ $report->created_at?->toIso8601String() }}">{{ \App\Support\Labels::ago($report->created_at) }}</time>{{ $report->hidden ? ' · already hidden' : '' }}</p>
                <blockquote class="preserve-lines">{{ $report->preview }}</blockquote>
                <p><strong>Reason:</strong> {{ $report->reason }}</p>
            </div>
            <div class="page-actions">
                <form method="post" action="/staff/feed/{{ $report->post_id }}/hide">@csrf
                    @if ($report->comment_id)<input type="hidden" name="commentId" value="{{ $report->comment_id }}">@endif
                    <input type="hidden" name="hidden" value="true"><input type="hidden" name="reason" value="{{ $report->reason }}">
                    <button class="button">Hide {{ $report->comment_id ? 'comment' : 'post' }}</button>
                </form>
                <form method="post" action="/staff/feed/reports/{{ $report->id }}/dismiss">@csrf<button class="button outline">Dismiss</button></form>
            </div>
        </div>
    @endforeach
</section>
@endsection
