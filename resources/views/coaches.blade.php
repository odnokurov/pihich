@extends('layout')
@section('title', 'Тренеры')
@push('styles')
    <link rel="stylesheet" href="{{ asset('style/coaches.css') }}">
@endpush
@section('content')
    <section class="branches-banner-section container">
        <div class="branches-banner-container">
            <h1 class="branches-banner-title">Наши тренеры</h1>
        </div>
    </section>
    <section class="section coach-section catalog-section">
        <form method="get" class="filter">
            <label>Филиал
                <select name="gym">
                    <option value="">Все филиалы</option>
                    @foreach ($gyms as $gym)
                        <option value="{{ $gym->id }}" @selected($selectedGym?->id === $gym->id)>{{ $gym->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="action">Показать</button>
        </form>
        <div class="coach-grid">
            @forelse ($trainers as $trainer)
                @include('partials.trainer')
            @empty
                <p>В этом разделе пока нет тренеров.</p>
            @endforelse
        </div>
    </section>
@endsection
