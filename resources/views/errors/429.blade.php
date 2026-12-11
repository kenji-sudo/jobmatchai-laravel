@extends('layouts.app')
@section('title', 'Too many requests')
@section('content')
@include('errors.card', ['message' => 'Too many requests were sent. Wait a minute, then try again.'])
@endsection
