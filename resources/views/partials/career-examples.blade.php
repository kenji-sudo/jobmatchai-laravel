{{-- Port of _CareerExamples.cshtml: illustrative roles for career planning, clearly labeled as not hiring. --}}
@if (count($examples) > 0)
    <section class="remote-section" aria-label="Career examples" style="margin-block:2rem">
        <div class="remote-head"><div><p class="eyebrow">Career exploration</p><h2>Explore career opportunities ({{ count($examples) }})</h2><p>Illustrative job postings for career planning. These are not active vacancies or offers from employers.</p></div></div>
        <div class="remote-grid">
        @foreach ($examples as $item)
            <article class="job-item external" style="align-items:flex-start">
                <span class="job-logo" aria-hidden="true">{{ jm_icon('briefcase') }}</span>
                <div class="job-item-body">
                    <p class="eyebrow">Career example · Not hiring</p>
                    <h3>{{ $item['title'] }}</h3>
                    <p class="job-company">{{ \App\Support\AcademicPrograms::label($item['program']) }}</p>
                    <p class="job-meta">{{ $item['location'] }} · {{ \App\Support\Labels::type($item['type']) }}</p>
                    <details><summary>Role details and skills</summary>
                        <p>Explore typical responsibilities and develop the following skills for this career path.</p>
                        <ul class="skill-tags">@foreach ($item['skills'] as $skill)<li>{{ $skill }}</li>@endforeach</ul>
                        @if ($item['type'] === 'Internship')<p>School endorsement, an approved training agreement and supervision are required for actual OJT.</p>@endif
                        <p>Check real employer requirements, including any required professional license, before applying elsewhere.</p>
                    </details>
                    <a class="button outline" href="/jobs?program={{ $item['program'] }}&amp;type={{ $item['type'] }}&amp;q={{ rawurlencode($item['title']) }}">Search verified jobs for this role</a>
                    <a href="/jobs?program=all&amp;q={{ rawurlencode($item['title']) }}#remote-title">Search external openings</a>
                </div>
            </article>
        @endforeach
        </div>
    </section>
@endif
