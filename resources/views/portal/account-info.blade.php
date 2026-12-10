@extends('layouts.app')
@section('title', 'Profile')
@section('portal', '1')
@section('content')
<section class="card guide-section">
<p class="eyebrow">YOUR ACCOUNT</p>
<h1>My Profile</h1>
<div class="csharp-form-grid">
<label>Full name<input value="{{ $authUser->full_name }}" readonly></label>
<label>Email<input value="{{ $authUser->email }}" readonly></label>
<label>Account type<input value="{{ $authUser->role }}" readonly></label>
</div>
<p>Student educational details and resume tools are available to Student accounts. Your account details here come from your signed-in session.</p>
<div class="guide-actions">
<a class="button" href="/jobs">Explore Jobs</a>
<a class="button outline" href="/portal/assistant">AI Assistant</a>
</div>
</section>
@endsection
