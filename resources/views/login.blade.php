@extends('layout')
@section('title', 'Вход')
@push('styles')
    <link rel="stylesheet" href="{{ asset('style/login.css') }}">
@endpush
@section('content')
    @include('partials.auth-form', ['register' => false])
@endsection
