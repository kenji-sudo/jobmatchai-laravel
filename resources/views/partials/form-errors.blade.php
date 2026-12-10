{{-- Panel revision 7: lists the fields the server rejected so jobmatch-panel-revisions.js can highlight each one. --}}
@php $fieldErrors = (array) session('FieldErrors', []); @endphp
@if ($fieldErrors)
<div class="csharp-alert jm-error-summary" role="alert">
    <strong>{{ $title ?? 'The vacancy cannot be posted yet. Fix the highlighted fields:' }}</strong>
    <ul>@foreach (collect($fieldErrors)->flatten()->unique() as $message)<li>{{ $message }}</li>@endforeach</ul>
</div>
<script type="application/json" id="jm-field-errors">{!! json_encode($fieldErrors, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endif
