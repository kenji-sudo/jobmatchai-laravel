<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'JobMatchAI') · WCC JobMatchAI</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="topbar">
    <div class="wrap">
        <a class="brand" href="{{ route('home') }}">WCC <span>JobMatchAI</span></a>
        <nav class="nav">
            <a href="{{ route('jobs.index') }}" @class(['active' => request()->routeIs('jobs.*')])>Jobs</a>
            @auth
                @switch(auth()->user()->role->value)
                    @case('job_seeker')
                        <a href="{{ route('seeker.dashboard') }}" @class(['active' => request()->routeIs('seeker.dashboard')])>Dashboard</a>
                        <a href="{{ route('seeker.recommendations') }}" @class(['active' => request()->routeIs('seeker.recommendations', 'seeker.match')])>Recommendations</a>
                        <a href="{{ route('seeker.resumes.index') }}" @class(['active' => request()->routeIs('seeker.resumes.*')])>Resumes</a>
                        <a href="{{ route('seeker.portfolio') }}" @class(['active' => request()->routeIs('seeker.portfolio')])>Portfolio</a>
                        <a href="{{ route('seeker.applications.index') }}" @class(['active' => request()->routeIs('seeker.applications.*')])>Applications</a>
                        <a href="{{ route('seeker.profile') }}" @class(['active' => request()->routeIs('seeker.profile')])>Profile</a>
                        @break
                    @case('employer')
                        <a href="{{ route('employer.dashboard') }}" @class(['active' => request()->routeIs('employer.dashboard', 'employer.applicant*')])>My Vacancies</a>
                        <a href="{{ route('employer.jobs.create') }}" @class(['active' => request()->routeIs('employer.jobs.create')])>Post a Job</a>
                        <a href="{{ route('employer.company') }}" @class(['active' => request()->routeIs('employer.company')])>Company Profile</a>
                        @break
                    @case('admin')
                        <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>Overview</a>
                        <a href="{{ route('admin.vacancies') }}" @class(['active' => request()->routeIs('admin.vacancies', 'employer.*')])>Vacancies</a>
                        <a href="{{ route('admin.companies') }}" @class(['active' => request()->routeIs('admin.companies')])>Companies</a>
                        <a href="{{ route('admin.users') }}" @class(['active' => request()->routeIs('admin.users')])>Users</a>
                        <a href="{{ route('admin.skills') }}" @class(['active' => request()->routeIs('admin.skills')])>Skills Ontology</a>
                        @break
                @endswitch
            @endauth
        </nav>
        @auth
            <span class="small" style="color:#d0d9e8">{{ auth()->user()->name }} · {{ auth()->user()->role->label() }}</span>
            <form method="POST" action="{{ route('logout') }}" class="inline">@csrf<button class="btn btn-sm btn-gold">Sign out</button></form>
        @else
            <a class="btn btn-sm btn-ghost" href="{{ route('login') }}">Sign in</a>
            <a class="btn btn-sm btn-gold" href="{{ route('register') }}">Register</a>
        @endauth
    </div>
</header>
<main class="wrap">
    @if (session('status'))<div class="alert alert-ok">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="alert alert-bad"><strong>Please fix the highlighted field{{ $errors->count() > 1 ? 's' : '' }} below.</strong>
            @foreach ($errors->all() as $e)<div class="small">• {{ $e }}</div>@endforeach</div>
    @endif
    @yield('content')
</main>
<footer>World Citi Colleges – Quezon City · JobMatchAI · Personal data is processed under RA 10173 (<a href="{{ route('privacy') }}">Privacy notice</a>)</footer>
<script>
// Jump to the first highlighted field after a failed submit.
const firstInvalid = document.querySelector('.is-invalid');
if (firstInvalid) { firstInvalid.scrollIntoView({behavior: 'smooth', block: 'center'}); if (firstInvalid.focus) firstInvalid.focus({preventScroll: true}); }
// Person-name fields: block numbers, symbols and repeated spaces while typing.
document.querySelectorAll('[data-person-name]').forEach(el => el.addEventListener('input', () => {
    const clean = el.value.replace(/[^\p{L} ]/gu, '').replace(/ {2,}/g, ' ').replace(/^ /, '');
    if (clean !== el.value) el.value = clean;
}));
</script>
@stack('scripts')
</body>
</html>
