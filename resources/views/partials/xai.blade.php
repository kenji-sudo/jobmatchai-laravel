{{-- Explainable-AI breakdown with percentages. Points are out of 100, so each value is a percentage of the total score. --}}
<table class="small" style="margin-bottom:8px">
    <thead><tr><th>Criterion</th><th style="width:38%">Requirement met</th><th class="pct" style="text-align:right">Weight</th><th class="pct" style="text-align:right">Contribution</th></tr></thead>
    <tbody>
    @foreach ($contributions as $c)
        @php($met = $c['specified'] ? round($c['feature_value'] * 100) : null)
        <tr>
            <td><strong>{{ $c['label'] }}</strong>@unless($c['specified'])<div class="muted">not counted</div>@endunless</td>
            <td>
                @if ($c['specified'])
                    <div class="bar" title="{{ $met }}% met"><span style="width: {{ $met }}%; background: {{ $met >= 70 ? 'var(--ok)' : ($met >= 40 ? '#d38b00' : 'var(--bad)') }}"></span></div>
                    <div><strong class="pct">{{ $met }}%</strong> <span class="muted">· {{ $c['detail'] }}</span></div>
                @else
                    <span class="muted">{{ $c['detail'] }}</span>
                @endif
            </td>
            <td class="pct" style="text-align:right">{{ number_format($c['max_points'], 1) }}%</td>
            <td class="pct" style="text-align:right"><strong>{{ number_format($c['shap_value'], 1) }}%</strong></td>
        </tr>
    @endforeach
    <tr>
        <td colspan="2"><strong>Total match score</strong></td>
        <td class="pct" style="text-align:right">100%</td>
        <td class="pct" style="text-align:right"><strong>{{ number_format(collect($contributions)->sum('shap_value'), 1) }}%</strong></td>
    </tr>
    </tbody>
</table>
<p class="small muted"><strong>Requirement met</strong> = how much of that criterion you satisfy. <strong>Weight</strong> = its share of the score for this vacancy (criteria a vacancy does not specify are left out). <strong>Contribution</strong> = Weight × Met — each criterion's exact Shapley contribution, so they add up to the total.</p>
