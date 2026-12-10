@extends('layouts.app')
@section('title', 'Academic records')
@section('portal', '1')
@section('content')
<header class="page-head jm54-banner"><div class="jm54-copy"><div>
        <p class="eyebrow">Placement office</p>
        <h1>Academic records</h1>
        <p>Upload the registrar's roster so student and alumni profiles can be checked against official records. Employers see a "Registrar verified" badge on applicants whose details match.</p>
    </div></div><div class="jm54-art" aria-hidden="true"><div class="jm54-robot">@include('partials.career-guide-mascot', ['mood' => 'workspace'])</div><div class="jm54-greeting"><strong>Hi, I’m Jay-Jay!</strong><p>I’m here to help you take your next step.</p></div></div></header>

<div class="stat-row">
    <div><span>Records on file</span><strong>{{ $summary['records'] }}</strong><small>{{ $summary['graduates'] }} graduates</small></div>
    <div><span>Students verified</span><strong>{{ $summary['students_verified'] }}</strong><small>{{ $summary['students_not_verified'] }} not verified</small></div>
    <div><span>Alumni verified</span><strong>{{ $summary['alumni_verified'] }}</strong><small>{{ $summary['alumni_not_verified'] }} not verified</small></div>
    <div><span>Last upload</span><strong>{{ $summary['last_upload'] ? \App\Support\Labels::ago($summary['last_upload']) : 'Never' }}</strong><small>Upload again to update</small></div>
</div>

<section class="card guide-section">
    <h2>Upload the roster</h2>
    <p>Export a CSV from the registrar's system. Rows are added or replaced by Student ID; rows with problems are skipped and listed below. Matching profiles are updated to the registrar's details right away.</p>
    <form method="post" action="/staff/academic-records" enctype="multipart/form-data" class="upload-row">@csrf
        <label>Registrar CSV (up to 5 MB)<input type="file" name="file" accept=".csv,text/csv" required></label>
        <button class="button">Upload roster</button>
    </form>
    @if ($errors_list)
        <details class="faq" open>
            <summary>{{ count($errors_list) }} {{ count($errors_list) === 1 ? 'row needs' : 'rows need' }} fixing</summary>
            <ul class="roster-errors">@foreach ($errors_list as $error)<li>{{ $error }}</li>@endforeach</ul>
        </details>
    @endif
</section>

<section class="card guide-section">
    <div class="workflow-list-heading"><h2>File format</h2><a class="button outline" href="/staff/academic-records/template.csv">Download template</a></div>
    <div class="table-scroll">
        <table class="data-table">
            <thead><tr><th scope="col">Column</th><th scope="col">Required</th><th scope="col">Example</th></tr></thead>
            <tbody>
                <tr><td>Student ID</td><td>Yes</td><td>22-QC12345</td></tr>
                <tr><td>First name, Last name</td><td>Yes</td><td>Juan, Dela Cruz</td></tr>
                <tr><td>Program</td><td>Yes</td><td>BSIT or BS Information Technology</td></tr>
                <tr><td>Year level</td><td>No</td><td>Graduating</td></tr>
                <tr><td>Graduation date</td><td>Graduates only</td><td>2026-06-15 (expected date for students)</td></tr>
                <tr><td>GWA</td><td>No</td><td>1.75</td></tr>
                <tr><td>Status</td><td>No</td><td>Enrolled or Graduated</td></tr>
            </tbody>
        </table>
    </div>
</section>

<section class="card guide-section">
    <h2>How matching works</h2>
    <ul class="guide-list">
        <li><strong>Student ID and name match:</strong> program, year level, graduation date and GWA come from the roster and the student can't change them.</li>
        <li><strong>Student ID belongs to someone else:</strong> the profile can't be saved.</li>
        <li><strong>Student ID not in the roster:</strong> the student can still use JobMatchAI, but the profile shows "Not verified".</li>
        <li><strong>Alumni:</strong> matched to a graduate row by first and last name; program and graduation year then come from the roster.</li>
    </ul>
    <p class="post-sub">The roster holds GWAs. Only staff can upload it, and it is never shown to employers or students.</p>
</section>
@endsection
