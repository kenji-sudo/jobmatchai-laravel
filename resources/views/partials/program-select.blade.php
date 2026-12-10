@php $current = (string) ($program ?? ''); $known = \App\Support\AcademicPrograms::knownCode($current); @endphp
<label>Degree program
    <select name="Program" required>
        <option value="">Choose your program</option>
        @foreach (\App\Support\AcademicPrograms::ALL as $code => $name)
            <option value="{{ $code }}" @selected($known === $code)>{{ $name }} ({{ $code }})</option>
        @endforeach
        @if ($known === null && $current !== '')
            <option value="{{ $current }}" selected>{{ $current }} (as previously entered)</option>
        @endif
    </select>
</label>
