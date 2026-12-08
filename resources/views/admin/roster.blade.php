@extends('layout')
@section('title', 'Посещения')
@push('styles')
    <link rel="stylesheet" href="{{ asset('style/index.css') }}">
@endpush
@section('content')
    <div class="workspace">
        <h1>{{ $slot->title }} · {{ $slot->gym->name }}</h1>
        <p>{{ $startLabel }}</p>
        @include('admin.nav')
        @forelse ($bookings as $booking)
            <article class="panel">
                <strong>{{ $booking['name'] }}</strong>
                <p>{{ $booking['status'] }}</p>
                @if ($booking['canMark'])
                    <form method="post" action="{{ route('admin.attendance', [$slot, $booking['id']]) }}" class="filter">
                        @csrf
                        <button class="action" name="status" value="attended">Посещена</button>
                        <button class="action" name="status" value="missed">Пропущена</button>
                    </form>
                @endif
            </article>
        @empty
            <p>На эту тренировку пока нет записей.</p>
        @endforelse
        @include('partials.pagination', ['paginator' => $bookings])
    </div>
@endsection
