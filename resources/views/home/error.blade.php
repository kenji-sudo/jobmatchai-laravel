@extends('layouts.app')
@section('title', 'Error')
@section('content')
<section class="page-container">
<div class="card guide-section">
<p class="eyebrow">LET’S GET YOU BACK ON TRACK</p>
<h1>We couldn’t complete that request.</h1>
<p>{{ $message ?? 'We could not complete that request. Please try again.' }}</p>
<a class="button" href="/">Return home</a>
</div>
</section>
@endsection
