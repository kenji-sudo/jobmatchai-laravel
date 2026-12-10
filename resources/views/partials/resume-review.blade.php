{{-- Port of _ResumeReview / _StudioResumeReview / _ProfileResumeReview. $variant: plain | studio | profile --}}
@php
    $variant = $variant ?? 'plain';
    $sections = \App\Services\Resume\ResumeReview::extract($text);
    $sections['Certifications'] = \App\Services\Resume\ResumeReview::certificationCandidates($text);
    if (count($sections['Certifications']) === 0) unset($sections['Certifications']);
    $sectionClass = ['plain' => '', 'studio' => ' studio-review', 'profile' => ' pf21-review'][$variant];
    $prefix = $variant === 'profile' ? 'pf21' : 'studio';
    $candidateName = \App\Services\Resume\ResumeReview::nameCandidate($text);
    $registeredName = $authUser?->full_name;
@endphp
<section class="card guide-section{{ $sectionClass }}"><p class="eyebrow">Automatic resume review · private</p><h2>Background &amp; credentials</h2><p>Your resume automatically fills this private background preview. Existing account and school records are preserved. Review missing or incorrect information before sharing. Extracted claims are not verified credentials.</p>
@if ($authUser && $authUser->isCandidate() && \App\Services\Resume\ResumeReview::nameDiffers($candidateName, $registeredName))
    <article class="jm-review-card{{ $variant === 'studio' ? ' studio-identity' : ($variant === 'profile' ? ' pf21-identity-review' : '') }}"><p class="eyebrow">Identity review</p><h3>Check your registered name</h3><p>Registered name: <strong>{{ $registeredName }}</strong></p><p>Possible name in resume: <strong>{{ $candidateName }}</strong></p><p>This may be a formatting difference or an incorrect document. Your account name has not changed. Confirm ownership and request correction if needed.</p><a class="button outline" href="/portal/contact-placement">Request name review</a></article>
@endif
<div class="jm-review-grid">
@foreach ($sections as $key => $lines)
    @php $title = $key === 'Experience' ? 'Experience & projects' : $key; @endphp
    @if ($variant === 'plain')
        <article class="jm-review-card"><span class="jm-role-badge">{{ count($lines) ? 'Detected · review' : 'Not detected' }}</span><h3>{{ $title }}</h3>@if (count($lines))<ul>@foreach ($lines as $line)<li>{{ $line }}</li>@endforeach</ul>@else<p>No matching section detected. Review the extracted text; re-upload a text-based PDF or DOCX if sections are missing. Add only accurate missing details.</p>@endif</article>
    @else
        <details class="jm-review-card {{ $prefix }}-detection">
            <summary><span class="{{ $prefix }}-detection-title"><span class="{{ $prefix }}-state {{ count($lines) ? 'found' : 'missing' }}">{{ count($lines) ? 'Detected · review' : 'Not detected' }}</span><strong>{{ $title }}</strong>@if ($variant === 'studio' && count($lines))<small class="studio-snippet">{{ $lines[0] }}</small>@endif</span></summary>
            @if (count($lines)) <ul>@foreach ($lines as $line)<li>{{ $line }}</li>@endforeach</ul>
            @else <p>{{ $variant === 'studio' ? 'No matching section found. Add accurate details if available.' : 'No matching section detected. Review the extracted text or upload a text-based PDF or DOCX if information is missing.' }}</p> @endif
        </details>
    @endif
@endforeach
</div>
@if ($authUser?->hasRole('Student'))<a class="button outline" href="/portal/skills">Review skills &amp; certifications</a>@else<a class="button outline" href="/portal/alumni">Review profile</a> <a class="button outline" href="/portal/employment">Review experience</a>@endif
</section>
