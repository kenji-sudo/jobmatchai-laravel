{{-- Panel revision 9: the score breakdown shows percentages for each criterion. Weighted additive scoring, not a trained model. --}}
@php
    $specified = collect($result['components'])->where('specified', true)->sum(fn ($c) => $c['importance'] * 100);
    $pct = fn ($v) => rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.').'%';
@endphp
<table class="jm-xai-table">
    <caption class="sr-only">Score breakdown in percentages</caption>
    <thead>
        <tr>
            <th scope="col">Criterion</th>
            <th scope="col" class="num" title="How much of this requirement you meet">Met</th>
            <th scope="col" class="num" title="Share of the score this criterion is worth for this vacancy">Weight</th>
            <th scope="col" class="num" title="Percentage points this criterion adds to your match">Contribution</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($result['components'] as $c)
        @php
            $points = $c['importance'] * 100;
            $met = $points == 0 ? 0 : $c['value'] / $points * 100;
            $weight = $specified == 0 ? 0 : $points / $specified * 100;
            $contribution = $specified == 0 ? 0 : $c['value'] / $specified * 100;
        @endphp
        <tr class="{{ $c['specified'] ? '' : 'not-specified' }}">
            <th scope="row">{{ $c['name'] }}<small>{{ $c['impact'] }}</small></th>
            @if ($c['specified'])
                <td class="num">{{ $pct($met) }}<span class="jm-xai-bar" aria-hidden="true"><span style="width:{{ number_format($met, 0, '.', '') }}%"></span></span></td>
                <td class="num">{{ $pct($weight) }}</td>
                <td class="num"><strong>{{ $pct($contribution) }}</strong></td>
            @else
                <td class="num" colspan="3">Not specified · 0%</td>
            @endif
        </tr>
    @endforeach
    </tbody>
    <tfoot>
        <tr><th scope="row">Total match</th><td></td><td class="num">100%</td><td class="num"><strong>{{ $pct($result['score']) }}</strong></td></tr>
    </tfoot>
</table>
<p class="jm-hint">Weight is each criterion's share of the criteria this vacancy specifies (skills 50, program 25, certifications 15, experience 10). Contribution = Met × Weight; the contributions add up to the total.</p>
