@php
    $user = auth()->user();
    $portal = trim($__env->yieldContent('portal')) === '1';
    $chat = request()->is('portal/assistant');
    $sidebar = $user !== null;
    $activeRole = $user?->role;
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#173f75">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'JobMatchAI') | WCC JobMatchAI</title>
<link rel="icon" type="image/x-icon" href="/favicon.ico">
<link rel="manifest" href="/manifest.webmanifest">
@foreach (['jobmatch-fonts', 'jobmatch-current', 'jobmatch-stitch', 'jobmatch-navigation', 'jobmatch-assistant', 'jobmatch-robot', 'jobmatch-onboarding', 'jobmatch-controls'] as $sheet)
<link rel="stylesheet" href="{{ jm_asset('/css/'.$sheet.'.css') }}">
@endforeach
<link rel="stylesheet" href="/vendor/flatpickr/flatpickr.min.css">
<link rel="stylesheet" href="{{ jm_asset('/css/csharp-portal.css') }}">
@if ($chat)<link rel="stylesheet" href="{{ jm_asset('/css/jobmatch-chat-room.css') }}">@endif
<link rel="stylesheet" href="{{ jm_asset('/css/jobmatch-responsive.css') }}">
<link rel="stylesheet" href="{{ jm_asset('/css/jobmatch-system.css') }}">
@unless ($chat)<link rel="stylesheet" href="{{ jm_asset('/css/jobmatch-catchat.css') }}">@endunless
@foreach (['jobmatch-polish', 'jobmatch-future', 'jobmatch-premium', 'jobmatch-adaptive', 'jobmatch-home-next', 'jobmatch-auth-next'] as $sheet)
<link rel="stylesheet" href="{{ jm_asset('/css/'.$sheet.'.css') }}">
@endforeach
@if ($user?->isStaff())
<link rel="stylesheet" href="{{ jm_asset('/css/jobmatch-staff-next.css') }}">
<script src="{{ jm_asset('/js/jobmatch-staff-next.js') }}" defer></script>
@endif
@foreach (['jobmatch-career-premium', 'jobmatch-portal-refined', 'jobmatch-workspace-54', 'jobmatch-panel-revisions'] as $sheet)
<link rel="stylesheet" href="{{ jm_asset('/css/'.$sheet.'.css') }}">
@endforeach
@stack('head')
<link rel="apple-touch-icon" href="/images/jobmatch/current/app-icon-192.png">
</head>
<body id="page-top" class="stitch-ui {{ $portal ? 'portal-page' : 'public-page' }} {{ $sidebar ? 'has-sidebar' : '' }} {{ $activeRole ? 'jm-workspace-'.strtolower($activeRole) : '' }}">
<a class="skip-link" href="#main-content">Skip to content</a>
<header class="site-header {{ $user ? 'has-account' : '' }}">
<a class="brand" href="/" aria-label="WCC JobMatchAI home">
<img src="/images/jobmatch/current/wcc-logo.png" alt="World Citi Colleges Quezon City" width="345" height="64">
<span class="jm-wordmark">JobMatch<span>AI</span></span>
</a>
@if (! $sidebar && request()->is('register'))
    <div class="jm-public-role-badges" aria-label="Available account types">
        <span class="jm-role-badge jm-role-student">{{ jm_icon('graduation') }}<span>Student</span></span>
        <span class="jm-role-badge jm-role-alumni">{{ jm_icon('certificate') }}<span>Alumni</span></span>
        <span class="jm-role-badge jm-role-employer">{{ jm_icon('briefcase') }}<span>Employer</span></span>
    </div>
@endif
<details class="compact-menu" data-navigation>
<summary aria-controls="jobmatch-menu-links" aria-label="Menu">
<span aria-hidden="true">☰</span>
<span class="menu-closed-label">Menu</span>
<span class="menu-open-label">Close menu</span>
</summary>
<div class="compact-menu-panel">
<div class="jm-menu-intro"><strong>Explore JobMatchAI</strong><small>Your career and recruitment navigation</small></div>
<nav id="jobmatch-menu-links" aria-label="Main navigation">@include('partials.navigation', ['sidebarOnly' => false])</nav>
<button type="button" class="jm-install-menu" data-jm-install>{{ jm_icon('download') }} Install JobMatchAI</button>
<div class="menu-footer">
<span>Built for your next chapter.</span>
<span class="menu-keyboard-hint"><kbd>Esc</kbd> to close</span>
</div>
</div>
</details>
@if ($user)
<a class="button outline inbox-shortcut" aria-label="Open inbox" href="/portal/inbox">{{ jm_icon('team') }}<span>Inbox</span></a><details class="account-menu">
<summary>
<span class="profile-avatar">@if (app(\App\Services\PrivateFiles::class)->hasPhoto($user->id))<img src="/portal/profile-photo/image" width="32" height="32" style="object-fit:cover;border-radius:50%;" alt="">@else{{ mb_strtoupper(mb_substr($user->full_name, 0, 1)) ?: 'J' }}@endif</span>
<span class="account-name">{{ $user->full_name }}</span>
<span class="jm-role-badge jm-role-{{ strtolower($user->role) }}" title="{{ $user->role }}" aria-label="{{ $user->role }} account">{{ jm_icon(match ($user->role) { 'Student' => 'graduation', 'Alumni' => 'certificate', 'Employer' => 'briefcase', default => 'team' }) }}<span>{{ $user->roleLabel() }}</span></span>
<span aria-hidden="true">⌄</span>
</summary>
<a href="/portal/profile">My profile</a>
<a href="/portal/account">Account settings</a>
<form method="post" action="/logout">@csrf<button type="submit">Log out</button>
</form>
</details>
@else
<div class="auth-nav">
<a class="button" href="/register">Register</a>
<a href="/login">Login</a>
</div>
@endif
</header>
@if ($sidebar)<div class="app-shell"><aside class="app-sidebar" aria-label="Workspace"><nav aria-label="Workspace navigation">@include('partials.navigation', ['sidebarOnly' => true])</nav></aside>@endif
<main id="main-content" tabindex="-1" class="{{ $portal ? 'portal-main' : 'public-main' }}">
@if (session('Success'))<div class="csharp-alert success" role="status">{{ session('Success') }}</div>@endif
@if (session('Error'))<div class="csharp-alert" role="alert">{{ session('Error') }}</div>@endif
@if (config('jobmatch.demo_banner') && ! request()->is('/'))<div role="status" class="jm-compact-demo">Defense preview · Fictional sample records. Do not upload real personal documents.</div>@endif
@yield('content')</main>
@if ($sidebar)</div>@endif
@unless ($chat)
    @include('partials.companion')
    @include('partials.footer')
@endunless
<script src="/js/jobmatch-navigation.js" defer></script>
<script src="{{ jm_asset('/js/jobmatch-companion.js') }}" defer></script>
<script src="/vendor/flatpickr/flatpickr.min.js" defer></script>
<script src="{{ jm_asset('/js/jobmatch-controls.js') }}" defer></script>
<script src="{{ jm_asset('/js/csharp-portal.js') }}" defer></script>
<script src="{{ jm_asset('/js/jobmatch-responsive.js') }}" defer></script>
<script src="{{ jm_asset('/js/jobmatch-polish.js') }}" defer></script>
@stack('scripts')
<script src="{{ jm_asset('/js/jobmatch-registration.js') }}" defer></script>
<dialog id="jm-install-dialog" aria-labelledby="jm-install-title" class="jm-install-dialog">
    <form method="dialog"><button class="jm-dialog-close" aria-label="Close installation guide">×</button></form>
    <img src="/images/jobmatch/current/app-icon-192.png" width="64" height="64" alt="">
    <h2 id="jm-install-title">Install JobMatchAI</h2>
    <p data-jm-install-status role="status"></p>
    <div class="jm-install-steps"><p><strong>Android:</strong> Open Chrome, tap its menu, then Install app or Add to Home screen.</p><p><strong>iPhone / iPad:</strong> Open Safari, tap Share, then Add to Home Screen.</p><p><strong>Windows / Mac:</strong> Use the install option in a supported browser, such as Chrome or Edge.</p></div>
    <p>Installation requires a supported browser and a secure HTTPS address (or localhost for testing). Account features require a connection to the server.</p>
    <form method="dialog"><button class="button">Done</button></form>
</dialog>
<script src="{{ jm_asset('/js/jobmatch-install.js') }}" defer></script>
<script src="{{ jm_asset('/js/jobmatch-panel-revisions.js') }}" defer></script>
</body>
</html>
