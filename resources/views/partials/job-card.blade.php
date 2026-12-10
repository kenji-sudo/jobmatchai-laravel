{{-- Port of _JobCard.cshtml. $item (job board item), $mySkills, $selected, $href, $panelHref, $score --}}
@php
    use App\Support\Labels;
    $job = $item['job'];
    $skills = $item['skills'];
    $mine = $mySkills ?? null;
    $matched = $mine === null ? 0 : $skills->filter(fn ($s) => in_array($s['id'], $mine, true))->count();
    $salary = Labels::salary($job->min_salary, $job->max_salary, $job->salary_period);
    $closes = Labels::closes($job->deadline);
    $programs = \App\Services\Career\VacancyCriteria::parse($job->requirements)->programs;
    $selected = $selected ?? false;
@endphp
<article class="job-item {{ $selected ? 'is-selected' : '' }}" id="job-{{ $job->id }}">
    <span class="job-logo" aria-hidden="true">{{ Labels::initials($item['company']) }}</span>
    <div class="job-item-body">
        <h3><a class="job-item-link" href="{{ $href }}" data-job-id="{{ $job->id }}" @if (! empty($panelHref)) data-panel-href="{{ $panelHref }}" @endif @if ($selected) aria-current="true" @endif>{{ $job->title }}</a></h3>
        <p class="job-company">{{ $item['company'] }} <span class="jm-company-trust">{{ str_starts_with($item['company'], '[DEMO] ') ? 'Demo approval · fictional' : '✓ WCC reviewed employer' }}</span></p>
        @if (count($programs) > 0)<p class="job-meta">Accepted programs: {{ implode(', ', $programs) }}</p>@endif
        <p class="job-meta">{{ $job->location }} · {{ Labels::type($job->employment_type) }}{{ $salary === null ? '' : ' · '.$salary }}</p>
        <div class="jm-job-facts"><span>{{ $job->min_experience_years == 0 ? 'No minimum experience specified' : 'Minimum experience: '.$job->min_experience_years.' yr' }}</span><span>{{ $salary ?? 'Pay not disclosed' }}</span></div>
        @if (trim((string) $job->description) !== '')<p class="jm-job-summary">{{ $job->description }}</p>@endif
        @if ($skills->count() > 0)
            <ul class="job-skill-tags" aria-label="Required skills">
                @foreach ($skills->take(4) as $skill)
                    @php($has = $mine !== null && in_array($skill['id'], $mine, true))
                    <li class="{{ $has ? 'mine' : '' }}">{{ $has ? '✓ ' : '' }}{{ $skill['name'] }}</li>
                @endforeach
                @if ($skills->count() > 4)<li class="more">+{{ $skills->count() - 4 }} more</li>@endif
            </ul>
        @endif
        <p class="job-foot">
            @if (isset($score) && $score !== null)@php([$bandLabel, $bandCss] = Labels::band($score))<span class="match-score-badge {{ $bandCss }}">{{ number_format($score, 0) }}% match</span>@endif
            <span>{{ Labels::posted($job->posted_date) }}</span>
            @if ($closes !== null)<span class="{{ Labels::closingSoon($job->deadline) ? 'soon' : '' }}">{{ $closes }}</span>@endif
            @if ($mine !== null && $skills->count() > 0)<span class="match-badge {{ $matched === $skills->count() ? 'full' : ($matched === 0 ? 'none' : '') }}">You have {{ $matched }} of {{ $skills->count() }} skills</span>@endif
        </p>
    </div>
</article>
