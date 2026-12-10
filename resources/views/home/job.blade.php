@extends('layouts.app')
@section('title', $job->title)
@section('content')
<section class="page-container job-page">
    <a class="back-link" href="/jobs">← All jobs</a>
    <div class="card job-detail-card">
        @include('partials.job-detail', ['panel' => false])
    </div>
</section>
@endsection
