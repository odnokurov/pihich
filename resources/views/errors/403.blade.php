@extends('layout')
@section('title', 'Доступ закрыт')
@push('styles')
    <link rel="stylesheet" href="{{ asset('style/errors.css') }}">
@endpush
@section('content')
    <section class="workspace"><h1>Доступ закрыт</h1><a class="action" href="{{ route('home') }}">На главную</a></section>
@endsection
