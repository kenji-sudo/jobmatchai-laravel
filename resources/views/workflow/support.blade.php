@extends('layouts.app')
@section('title', 'Contact Placement')
@section('portal', '1')
@section('content')
<a class="workflow-back" href="/portal/inbox">← Back to inbox</a>
<div class="workflow-contact"><section><header class="workflow-hero jm54-banner"><div class="jm54-copy"><div><p class="eyebrow">Messages</p><h1>Contact the Placement Office</h1><p>Ask for help or report a problem. Staff reply in your inbox.</p></div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>
<form method="post" action="/portal/contact-placement" class="card guide-section">@csrf @include('partials.validation-summary')
<label for="Subject">What would you like help with?</label><input id="Subject" name="Subject" value="{{ old('Subject', $form['Subject']) }}" required minlength="3" maxlength="150" placeholder="Application guidance, account help, or career advice">
<label for="Message">Your message</label><textarea id="Message" name="Message" rows="5" required minlength="10" maxlength="4000" placeholder="Tell us what happened and the next step you need help with.">{{ old('Message', $form['Message']) }}</textarea>
<details class="workflow-context"><summary>Optional · Share selected AI context</summary><p>Your full AI chat is private to its session. Paste only the excerpt you want staff to see. Employers cannot read placement-support requests.</p><label for="AiExcerpt">Selected excerpt</label><textarea id="AiExcerpt" name="AiExcerpt" rows="3" maxlength="6000">{{ old('AiExcerpt') }}</textarea><label class="workflow-check"><input type="checkbox" name="ShareAiExcerpt" value="true" @checked(old('ShareAiExcerpt'))>I choose to share this excerpt with authorized staff.</label></details>
<div class="workflow-actions"><a href="/portal/inbox">Cancel</a><button class="button">Send to Placement Office →</button></div></form></section>
<aside class="card workflow-contact-aside"><div class="workflow-cat">{{ jm_robot() }}</div><h2>You’re in the right place.</h2><p>Be specific about your question so staff can give you a useful next step.</p><ul><li>Include the job title if your question concerns an application.</li><li>Never include passwords or API keys.</li><li>Check your inbox for the staff reply.</li></ul><a href="/portal/assistant">Need a quick answer? Ask your AI assistant ↗</a></aside></div>
@endsection
