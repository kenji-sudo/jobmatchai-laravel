@extends('layouts.app')
@section('title', 'Conversation')
@section('portal', '1')
@section('content')
@php $staff = $authUser->isStaff(); $open = $t->Status === 'Open'; @endphp
<div class="inbox26"><a class="workflow-back" href="/portal/inbox">← Back to inbox</a><div class="in26-thread-grid">
<section class="card workflow-conversation in26-conversation"><header class="workflow-thread-header"><div><p class="eyebrow">{{ $t->Kind }} · {{ $t->Status }}</p><h1>{{ $t->Subject }}</h1></div>@if ($staff && $t->Kind === 'Support')<form method="post" action="/portal/inbox/{{ $t->Id }}/resolve">@csrf<input type="hidden" name="resolved" value="{{ $open ? 'true' : 'false' }}"><button class="button outline">{{ $open ? 'Mark resolved' : 'Reopen request' }}</button></form>@endif</header>
<div class="workflow-messages" aria-label="Conversation messages" data-message-scroll>
@foreach ($t->messages as $m)<article class="workflow-message {{ $m->SenderUserId === $authUser->id ? 'is-mine' : '' }}"><header><strong>{{ $m->SenderName }}</strong><time datetime="{{ $m->CreatedAt?->toIso8601String() }}">{{ $m->CreatedAt?->format('d M · H:i') }} UTC</time></header><p class="preserve-lines">{{ $m->Body }}</p></article>@endforeach
</div>
@if ($open)<form method="post" action="/portal/inbox/{{ $t->Id }}" class="workflow-composer">@csrf<label for="reply">Your message</label><div><textarea id="reply" name="message" maxlength="4000" rows="2" required placeholder="Write your message…" data-enter-send>{{ session('MessageDraft') }}</textarea><button class="button">Send ↑</button></div><small>Enter to send · Only this conversation’s participants and authorized staff can read it.</small></form>
@else<p class="workflow-resolved">This request is resolved. Staff can reopen it if further help is needed.</p>@endif
</section><aside class="in26-panel in26-rail">@include('partials.inbox-career-tools')</aside></div><a class="workflow-back" href="/portal/inbox/{{ $t->Id }}">Refresh conversation</a>
</div>
@endsection
