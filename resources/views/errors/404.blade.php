@extends('layouts.app')
@section('title', 'Page not found')
@section('content')
@include('errors.card', ['message' => 'We couldn’t find that page. It may have been moved, closed or removed.'])
@endsection
