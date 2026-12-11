@extends('layouts.app')
@section('title', 'Access denied')
@section('content')
@include('errors.card', ['message' => 'Your account does not have access to this page.'])
@endsection
