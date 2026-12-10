@php($s = (float) $value)
<div @class(['score', 'hi' => $s >= 70, 'mid' => $s >= 40 && $s < 70, 'lo' => $s < 40]) title="Match score">{{ number_format($s, 0) }}%</div>
