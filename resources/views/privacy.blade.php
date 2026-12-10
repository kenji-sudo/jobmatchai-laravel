@extends('layouts.app')
@section('title', 'Privacy notice')
@section('content')
<div class="card">
    <h1>Privacy notice (Data Privacy Act of 2012, RA 10173)</h1>
    <p>JobMatchAI is a voluntary job-recommendation platform for World Citi Colleges – Quezon City graduating students and alumni and participating employers.</p>
    <h3>What we collect</h3>
    <ul><li>Account details: name, email, role, company name (employers).</li>
        <li>Job-seeker profile: program, graduation year, experience, contact number and address.</li>
        <li>Uploaded resumes and the text extracted from them.</li></ul>
    <h3>How we use it</h3>
    <ul><li>To extract skills and rank your fit for vacancies, with an explanation of every score.</li>
        <li>Employers first see a <strong>masked</strong> version of your resume (name, email, phone, address and links hidden) and an anonymous candidate code.</li>
        <li>Your identity and original resume are revealed to an employer only after they request an interview <strong>and you approve</strong>. Both timestamps are logged.</li></ul>
    <h3>Your choices</h3>
    <ul><li>Consent is recorded with a timestamp at registration. Use of the platform is optional.</li>
        <li>You may withdraw applications and delete resume versions that were not submitted to an employer.</li>
        <li>Hiring decisions are made by employers, not by JobMatchAI.</li></ul>
</div>
@endsection
