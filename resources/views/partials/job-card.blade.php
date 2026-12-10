<div class="card job">
    @isset($score) @include('partials.score', ['value' => $score]) @endisset
    <div style="flex:1">
        <h3><a href="{{ route('jobs.show', $job) }}">{{ $job->title }}</a></h3>
        <div class="muted small">{{ $job->employer->company_name }} · {{ $job->location ?: 'Location not stated' }} · {{ $job->employment_type->label() }}
            @if ($job->deadline) · Apply by {{ $job->deadline->format('M d, Y') }} @endif</div>
        <p class="small">{{ \Illuminate\Support\Str::limit($job->description, 180) }}</p>
        {{ $slot ?? '' }}
    </div>
</div>
