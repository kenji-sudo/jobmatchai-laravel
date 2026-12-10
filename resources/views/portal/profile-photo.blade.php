@extends('layouts.app')
@section('title', 'Profile photo')
@section('portal', '1')
@section('content')
<header class="page-head jm54-banner"><div class="jm54-copy"><div>
        <p class="eyebrow">Account</p>
        <h1>Profile photo</h1>
        <p>An optional photo for your profile. Only you, and employers you apply to, see your profile.</p>
    </div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>
@include('partials.validation-summary')
<section class="card guide-section photo-card">
    <span class="profile-avatar-lg" data-jm-photo-preview>
        @if ($hasPhoto) <img src="/portal/profile-photo/image" alt="Your profile photo" width="112" height="112"> @else {{ \App\Support\Labels::initials($authUser->full_name) }} @endif
    </span>
    <div>
        <form method="post" action="/portal/profile-photo" enctype="multipart/form-data">
            @csrf
            <label for="photo">{{ $hasPhoto ? 'Replace photo' : 'Choose a photo' }} <small>JPEG or PNG, up to 2 MB. A clear, front-facing photo works best. Preview your image before saving.</small></label>
            <input id="photo" name="photo" type="file" accept="image/jpeg,image/png" required>
            <div class="form-footer">
                <a href="/portal/profile">Back to profile</a>
                <button class="button">Save photo</button>
            </div>
        </form>
        @if ($hasPhoto)
            <form method="post" action="/portal/profile-photo/remove">
                @csrf
                <button class="button outline" data-confirm-action="Remove your profile photo?">Remove photo</button>
            </form>
        @endif
    </div>
</section>
<p><a href="/dashboard">Skip for now and go to your workspace</a></p>
@endsection
