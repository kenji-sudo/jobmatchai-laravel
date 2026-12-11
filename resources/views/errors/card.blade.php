{{-- Port of the C# Views/Shared/Error.cshtml card. --}}
<section class="page-container">
<div class="card guide-section">
<p class="eyebrow">LET’S GET YOU BACK ON TRACK</p>
<h1>{{ $heading ?? 'We couldn’t complete that request.' }}</h1>
<p>{{ $message }}</p>
<a class="button" href="/">Return home</a>
</div>
</section>
