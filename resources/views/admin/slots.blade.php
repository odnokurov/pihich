@extends('layout')
@section('title', 'Расписание')
@push('styles')
    <link rel="stylesheet" href="{{ asset('style/index.css') }}">
@endpush
@section('content')
    <div class="workspace">
        <h1>Расписание</h1>
        @include('admin.nav')
        @include('admin.slot-form', ['slot' => $newSlot, 'startValue' => '', 'endValue' => ''])
        @forelse ($slots as $row)
            <article class="panel">
                <strong>{{ $row['slot']->title }} · {{ $row['slot']->gym->name }}</strong>
                <p>{{ $row['startLabel'] }} · {{ $row['slot']->trainer->user->name }} · Записей {{ $row['slot']->occupied }} из {{ $row['slot']->capacity }}</p>
                <a href="{{ route('admin.roster', $row['slot']) }}">Записи и посещения</a>
                @include('admin.slot-form', $row)
            </article>
        @empty
            <p>Слотов пока нет.</p>
        @endforelse
        @include('partials.pagination', ['paginator' => $slots])
    </div>
@endsection
