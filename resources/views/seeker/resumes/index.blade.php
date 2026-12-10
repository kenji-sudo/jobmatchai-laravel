@extends('layouts.app')
@section('title', 'Resumes')
@section('content')
<h1>My resumes</h1>
<div class="card">
    <h3>Upload a resume</h3>
    <p class="small muted">Text-based PDF or DOCX only (max {{ config('jobmatch.resume.max_kb') / 1024 }} MB). Scanned or image-only files cannot be read. You can keep up to {{ $max }} versions.</p>
    <form method="POST" action="{{ route('seeker.resumes.store') }}" enctype="multipart/form-data" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        @csrf
        <input type="file" name="resume" accept=".pdf,.docx" required>
        <button class="btn btn-gold">Upload &amp; analyse</button>
    </form>
</div>
<div class="card">
<table>
    <thead><tr><th>File</th><th>Uploaded</th><th>Skills found</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($resumes as $r)
        <tr>
            <td><a href="{{ route('seeker.resumes.show', $r) }}">{{ $r->original_filename }}</a> @if ($r->is_primary)<span class="badge b-gold">Primary</span>@endif</td>
            <td class="small">{{ $r->created_at->format('M d, Y g:i A') }}</td>
            <td>{{ $r->skills_count }}</td>
            <td>@if ($r->processing_error)<span class="badge b-bad">Failed</span>@elseif ($r->extracted_text)<span class="badge b-ok">Analysed</span>@else<span class="badge b-warn">Processing</span>@endif</td>
            <td style="white-space:nowrap">
                @unless ($r->is_primary)
                    <form method="POST" action="{{ route('seeker.resumes.primary', $r) }}" class="inline">@csrf<button class="btn btn-sm btn-ghost">Make primary</button></form>
                @endunless
                <form method="POST" action="{{ route('seeker.resumes.destroy', $r) }}" class="inline" onsubmit="return confirm('Delete this resume version?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Delete</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">No resumes uploaded yet.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
