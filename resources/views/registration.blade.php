@extends('layout')
@section('title', 'Регистрация')
@push('styles')
    <link rel="stylesheet" href="{{ asset('style/registration.css') }}">
@endpush
@section('content')
    @include('partials.auth-form', ['register' => true])
@endsection
