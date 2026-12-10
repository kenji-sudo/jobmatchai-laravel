@php $original = $authUser ? app(\App\Services\PrivateFiles::class)->getResume($authUser->id) : null; @endphp
@if ($original)
<section class="card guide-section jm-document"><p class="eyebrow">Private document</p><h2>Resume preview</h2><p>{{ $original['name'] }}</p>
@if ($original['type'] === 'application/pdf') <iframe class="jm-pdf-preview" title="Your private PDF resume" src="/portal/resume/preview"></iframe>
@else <p>Word document — review the extracted text below or download the original to see its layout.</p> @endif
<a class="button outline" href="/portal/resume/download">Download original</a></section>
@endif
