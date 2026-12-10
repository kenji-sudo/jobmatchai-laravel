@php $key = str_replace('-', '', $commentId ?? $postId); @endphp
<form method="post" action="/feed/{{ $postId }}/report" class="report-form">@csrf
    <input type="hidden" name="returnUrl" value="{{ request()->getRequestUri() }}">
    @if ($commentId)<input type="hidden" name="commentId" value="{{ $commentId }}">@endif
    <fieldset>
        <legend>Report this {{ $commentId ? 'comment' : 'post' }}</legend>
        @foreach (\App\Http\Controllers\FeedController::REASONS as $reason)
            <label class="criteria-option"><input type="radio" name="reason" value="{{ $reason }}" required> {{ $reason }}</label>
        @endforeach
    </fieldset>
    <label for="report-details-{{ $key }}">Details (optional)</label>
    <input id="report-details-{{ $key }}" name="details" maxlength="300" placeholder="What should the Placement Office know?">
    <button class="button outline">{{ jm_icon('flag') }} Send report</button>
</form>
