{{-- Port of _ExternalJobs.cshtml. $m (catalog view model), $limit --}}
@php
    $feed = $m->external;
    $limit = $limit ?? null;
    $jobs = $limit ? array_slice($feed['jobs'], 0, $limit) : $feed['jobs'];
    $typeLabel = fn ($t) => ['FullTime' => 'Full-time', 'PartTime' => 'Part-time'][$t] ?? $t;
@endphp
<section class="remote-section" aria-labelledby="remote-title">
    <div class="remote-head">
        <div>
            <h2 id="remote-title">Remote openings from other sites</h2>
            <p>Listed by <a href="https://remotive.com/remote-jobs" target="_blank" rel="noopener noreferrer">Remotive</a>, not reviewed by the Placement Office. {{ $m->showAllRemote ? 'Showing every location.' : 'Showing roles open to applicants in the Philippines or worldwide.' }} Checked {{ \Illuminate\Support\Carbon::createFromTimestamp($feed['checked_at'], 'Asia/Manila')->format('M j, g:i A') }} PHT.</p>
        </div>
        @if ($limit === null && ($m->hiddenRemote > 0 || $m->showAllRemote))
            <a class="button outline" href="{{ $m->jobsUrl(null, ! $m->showAllRemote) }}">{{ $m->showAllRemote ? 'Only roles open to the Philippines' : 'Show all locations (+'.$m->hiddenRemote.')' }}</a>
        @elseif ($limit !== null)
            <a class="button outline" href="/jobs?program=all#remote-title">See all remote openings</a>
        @endif
    </div>
    @if ($feed['error'])<p role="status">{{ $feed['error'] }}</p>@endif
    @if (count($jobs) === 0 && ! $feed['error'])<p>No remote openings match right now.</p>@endif
    <div class="remote-grid">
        @foreach ($jobs as $job)
            <article class="job-item external">
                @include('partials.job-company-logo', ['company' => $job['company']])
                <div class="job-item-body">
                    <h3><a class="job-item-link" href="{{ $job['url'] }}" target="_blank" rel="noopener noreferrer">{{ $job['title'] }}<span class="sr-only"> (opens Remotive in a new tab)</span></a></h3>
                    <p class="job-company">{{ $job['company'] }}</p>
                    <p class="job-meta">{{ trim($job['location']) === '' ? 'Location not stated' : $job['location'] }} · {{ $typeLabel($job['type']) }}{{ trim($job['salary']) === '' ? '' : ' · '.$job['salary'] }}</p>
                    <p class="job-foot"><span>Published {{ date('M j, Y', $job['published']) }}</span><span class="external-tag">External ↗</span></p>
                    <a class="button outline j29-external-action" href="{{ $job['url'] }}" target="_blank" rel="noopener noreferrer">View original listing ↗</a>
                </div>
            </article>
        @endforeach
    </div>
</section>
