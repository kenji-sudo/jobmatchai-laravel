@extends('layouts.app')
@section('title', 'Placements')
@section('portal', '1')
@section('content')
@php
    $records = $placements;
    $label = fn ($v) => ['OfferAccepted' => 'Offer accepted', 'OfferDeclined' => 'Offer declined', 'Internship' => 'Internship / OJT'][$v] ?? $v;
    $style = fn ($v) => in_array($v, ['Hired', 'OfferAccepted']) ? 'positive' : ($v === 'Internship' ? 'training' : (in_array($v, ['Rejected', 'OfferDeclined']) ? 'closed' : 'pending'));
@endphp
<div class="place27">
<section class="pl27-hero jm54-banner"><div class="jm54-copy"><div><p class="pl27-kicker">WCC · YOUR CAREER JOURNEY</p><h1>Every milestone matters.</h1><p>Track your OJT and employment placement records, from your next opportunity to your next achievement.</p><div class="pl27-actions"><a class="pl27-gold" href="/portal/applications">My applications</a><a class="pl27-outline" href="/portal/recommendations">Explore job matches</a></div></div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></section>
@if ($error) <p class="csharp-alert" role="alert">{{ $error }}</p>
@else
<div class="pl27-stats" aria-label="Placement summary">
<div><span class="pl27-icon">{{ jm_icon('briefcase') }}</span><strong>{{ $records->count() }}</strong><small>Total records</small></div>
<div><span class="pl27-icon">{{ jm_icon('graduation-cap') }}</span><strong>{{ $records->where('placement_status', 'Internship')->count() }}</strong><small>Internship / OJT</small></div>
<div><span class="pl27-icon">{{ jm_icon('check') }}</span><strong>{{ $records->where('placement_status', 'Hired')->count() }}</strong><small>Hired</small></div>
<div><span class="pl27-icon">{{ jm_icon('clock') }}</span><strong>{{ $records->where('placement_status', 'Pending')->count() }}</strong><small>Pending review</small></div>
</div>
@endif
<div class="pl27-grid"><section class="pl27-panel"><header class="pl27-heading"><div><p class="pl27-kicker">PLACEMENT HISTORY</p><h2>My career milestones</h2></div>@if (! $error)<span class="pl27-count">{{ $records->count() }} records</span>@endif</header>
@if ($error)<p class="pl27-muted">Placement records may be incomplete. Refresh the page or contact the Placement Office for assistance.</p>
@elseif ($records->isEmpty())
<div class="pl27-empty"><span class="pl27-empty-icon">{{ jm_icon('briefcase') }}</span><div><h3>No placements yet</h3><p>Your OJT or employment records appear here when the Placement Office records a placement or an employer marks you as hired.</p><a class="button" href="/portal/recommendations">See job matches</a></div></div>
@endif
<div class="pl27-records">
@foreach ($records as $placement)
    @php $status = $placement->placement_status; @endphp
    <article class="pl27-record"><span class="pl27-marker" aria-hidden="true">{{ jm_icon('briefcase') }}</span><div class="pl27-record-body"><div class="pl27-record-title"><h3>{{ $label($status) }}</h3><span class="pl27-status {{ $style($status) }}">{{ $label($status) }}</span></div><time datetime="{{ $placement->placement_date?->format('Y-m-d') }}">Recorded {{ $placement->placement_date?->format('F j, Y') }}</time>@if (trim((string) $placement->notes) !== '')<details><summary>Placement notes</summary><p class="pl27-notes">{{ $placement->notes }}</p></details>@endif<a href="/jobs/{{ $placement->job_posting_id }}">View the vacancy →</a></div></article>
@endforeach
</div></section>
<aside class="pl27-side"><section class="pl27-panel"><p class="pl27-kicker">YOUR NEXT STEPS</p><h2>Career roadmap</h2><p class="pl27-muted">A guide to getting placed, not a record of completed steps.</p><ol class="pl27-roadmap"><li><span>01</span><div><a href="/portal/profile">Build your profile</a><small>Keep your career details accurate.</small></div></li><li><span>02</span><div><a href="/portal/recommendations">Find an opportunity</a><small>Explore jobs and internships.</small></div></li><li><span>03</span><div><a href="/portal/applications">Track your application</a><small>Follow actual recruitment updates.</small></div></li><li><span>04</span><div><a href="/portal/contact-placement">Coordinate your placement</a><small>Confirm OJT requirements with WCC.</small></div></li></ol></section><section class="pl27-panel pl27-help"><p class="pl27-kicker">A LITTLE HELP FROM JAY-JAY</p><h2>Ready for your next step?</h2><p>Get career guidance or contact the Placement Office about your records.</p><a class="button outline" href="/portal/assistant">Ask Jay-Jay</a><a href="/portal/contact-placement">Contact Placement Office →</a></section></aside></div></div>
@endsection
