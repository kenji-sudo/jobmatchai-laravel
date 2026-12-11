@extends('layouts.app')
@section('title', 'Page expired')
@section('content')
@include('errors.card', ['message' => 'Your session expired. Go back, refresh the page and try again.'])
@endsection
