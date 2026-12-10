{{-- Port of _JobDetail.cshtml. $job, $company, $industry, $skills (collection of [id,name]), $mySkills, $panel, $score, $published --}}
@php
    use App\Support\Labels;
    use App\Support\AcademicPrograms;
    $criteria = \App\Services\Career\VacancyCriteria::parse($job->requirements);
    $salary = Labels::salary($job->min_salary, $job->max_salary, $job->salary_period);
    $closes = Labels::closes($job->deadline);
    $u = auth()->user();
    $candidate = $u?->isCandidate() ?? false;
    $mine = $mySkills ?? null;
    $matched = $mine === null ? 0 : $skills->filter(fn ($s) => in_array($s['id'], $mine, true))->count();
    $experience = fn (int $y) => $y === 0 ? 'No minimum' : ($y === 1 ? '1 year' : "{$y} years");
    $panel = $panel ?? false;
    $published = $published ?? false;
    $score = $score ?? null;
@endphp
<article class="job-detail" aria-labelledby="job-title-{{ $job->id }}">
    <header class="job-detail-head">
        <span class="job-logo large" aria-hidden="true">{{ Labels::initials($company ?? $job->title) }}</span>
        <div>
            @if ($panel)<h2 id="job-title-{{ $job->id }}">{{ $job->title }}</h2>@else<h1 id="job-title-{{ $job->id }}">{{ $job->title }}</h1>@endif
            <p class="job-company">{{ $company ?? 'Employer' }}{{ trim((string) $industry) === '' ? '' : ' · '.$industry }}</p>
            <p class="job-meta">{{ $job->location }} · {{ Labels::posted($job->posted_date) }}{{ $job->is_active ? '' : ' · Closed' }}</p>
        </div>
    </header>
    <ul class="job-facts" aria-label="Key facts">
        <li>{{ Labels::type($job->employment_type) }}</li>
        <li>{{ $salary ?? 'Salary not disclosed' }}</li>
        <li>Experience: {{ $experience((int) $job->min_experience_years) }}</li>
        @if ($closes !== null)<li class="{{ Labels::closingSoon($job->deadline) ? 'soon' : '' }}">{{ $closes }}</li>@endif
    </ul>
    <div class="job-actions">
        @if ($candidate && $published)
            <a class="button" href="{{ $panel ? '/jobs/'.$job->id.'#apply' : '#apply' }}">Apply</a>
            <a class="button outline" href="/portal/recommendations?jobId={{ $job->id }}&amp;courseOnly=false#match-detail">{{ $score !== null ? number_format($score, 0).'% match · see why' : 'See how you match' }}</a>
        @elseif (! $u)
            <a class="button" href="/login">Sign in to apply</a>
            <a class="button outline" href="/register">Create an account</a>
        @endif
        @if ($panel)<a class="button outline" href="/jobs/{{ $job->id }}">Open full page</a>@endif
    </div>

    @if ($mine !== null && $skills->count() > 0)
        <section class="job-match-box" aria-labelledby="match-{{ $job->id }}">
            <h3 id="match-{{ $job->id }}">You have {{ $matched }} of {{ $skills->count() }} required skills</h3>
            <ul class="skill-check">
                @foreach ($skills as $skill)
                    @php($has = in_array($skill['id'], $mine, true))
                    <li class="{{ $has ? 'yes' : 'no' }}"><span aria-hidden="true">{{ $has ? '✓' : '✕' }}</span> {{ $skill['name'] }}<span class="sr-only">{{ $has ? ' (on your profile)' : ' (not on your profile)' }}</span></li>
                @endforeach
            </ul>
            @if ($matched < $skills->count())<p><a href="/portal/skills">Add skills you have</a> to your profile, or see the full comparison for program, certifications and experience.</p>@endif
        </section>
    @endif

    <section>
        <h3>About the job</h3>
        <p class="preserve-lines">{{ $job->description }}</p>
    </section>

    <section>
        <h3>Requirements</h3>
        <dl class="job-dl">
            <dt>Required skills</dt>
            <dd>@if ($skills->count() === 0)<span>None listed</span>@else<ul class="job-skill-tags">@foreach ($skills as $skill)<li class="{{ $mine !== null && in_array($skill['id'], $mine, true) ? 'mine' : '' }}">{{ $skill['name'] }}</li>@endforeach</ul>@endif</dd>
            <dt>Accepted programs</dt>
            <dd>{{ count($criteria->programs) === 0 ? 'Any program' : implode(', ', array_map(fn ($p) => ($c = AcademicPrograms::knownCode($p)) ? AcademicPrograms::label($c) : $p, $criteria->programs)) }}</dd>
            <dt>Certifications</dt>
            <dd>{{ count($criteria->certifications) === 0 ? 'None listed' : implode(', ', $criteria->certifications) }}</dd>
            <dt>Minimum experience</dt>
            <dd>{{ $experience((int) $job->min_experience_years) }}</dd>
            @if (trim((string) $job->preferred_skills) !== '')<dt>Nice to have</dt><dd>{{ $job->preferred_skills }}</dd>@endif
        </dl>
        @if (trim($criteria->notes) !== '')<p class="preserve-lines">{{ $criteria->notes }}</p>@endif
    </section>

    <section>
        <h3>Pay</h3>
        <dl class="job-dl"><dt>Salary</dt><dd>{{ $salary ?? 'Not disclosed' }}</dd></dl>
    </section>

    <p class="job-safety">{{ $published ? '✓ Employer and vacancy reviewed by the WCC Placement Office. This is not a guarantee of safety.' : 'This vacancy is not confirmed as published and reviewed.' }} Never pay fees or share passwords, codes, bank details or government IDs to apply. <a href="/portal/contact-placement?jobId={{ $job->id }}">Report a suspicious listing</a></p>

    @unless ($panel)
        @if ($candidate)
            <form id="apply" method="post" action="/portal/applications/{{ $job->id }}" class="job-apply">@csrf
                <h2>Apply for this job</h2>
                <p>Your name and note go to this employer. Check the company through an official contact before responding.</p>
                <label for="cover-note">Application note <small>Introduce yourself and your relevant skills (10 to 4,000 characters).</small></label>
                <textarea id="cover-note" name="coverNote" minlength="10" maxlength="4000" rows="5" required placeholder="I'm interested in this role because…">{{ old('coverNote', session('ApplicationDraft')) }}</textarea>
                <label class="workflow-check"><input type="checkbox" name="shareResumeText" value="true"> Share my resume text with this employer (contact details stay masked)</label>
                <div class="form-footer"><a href="/getting-started#apply-guide">How applying works</a><button class="button" type="submit">Submit application</button></div>
            </form>
        @elseif (! $u)
            <div class="job-apply"><h2>Apply for this job</h2><p>Sign in as a student or alumnus to apply.</p><div class="page-actions"><a class="button" href="/login">Sign in</a><a class="button outline" href="/register">Create an account</a></div></div>
        @endif
    @endunless
</article>
