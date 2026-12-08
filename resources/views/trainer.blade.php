@extends('layout')
@section('title', $trainer->user->name)
@push('styles')
    <link rel="stylesheet" href="{{ asset('style/coaches.css') }}">
@endpush
@section('content')
    <section class="workspace trainer-detail">
        <p class="trainer-back"><a class="outline-action" href="{{ route('trainers') }}">← Все тренеры</a></p>

        <article class="coach-card trainer-card">
            <div class="coach-image-wrapper">
                <img src="{{ asset($trainer->photo_path ?: 'images/anon.png') }}" alt="Фото тренера" class="coach-image">
            </div>
            <div class="trainer-info">
                <h1 class="trainer-name">{{ $trainer->user->name }}</h1>
                <p class="trainer-specialty">{{ $trainer->specialty }}</p>
                @if ($trainer->activeGyms->isNotEmpty())
                    <p class="coach-location">{{ $trainer->activeGyms->pluck('name')->implode(' · ') }}</p>
                @endif
                <div class="trainer-bio">
                    <h2>О тренере</h2>
                    <p>{{ $trainer->bio ?: 'Тренер пока не рассказал о себе.' }}</p>
                </div>
                @if ($canOpenChat)
                    <form method="post" action="{{ route('chat.open', $trainer) }}">
                        @csrf
                        <button class="action">Написать тренеру</button>
                    </form>
                @endif
            </div>
        </article>
    </section>
@endsection
