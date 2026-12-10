@php
    $key = mb_strtolower(trim((string) $company));
    $tone = str_contains($key, 'coalition') ? 'blue' : (str_contains($key, 'fluence') ? 'violet' : (str_contains($key, 'creative force') ? 'navy' : 'slate'));
@endphp
<span class="job-logo j29-company-logo j29-logo-{{ $tone }}" aria-hidden="true">{{ \App\Support\Labels::initials($company) }}</span>
