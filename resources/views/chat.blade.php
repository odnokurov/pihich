@extends('layout')
@section('title', 'Переписка')
@push('styles')
    <link rel="stylesheet" href="{{ asset('style/chat.css') }}">
@endpush
@section('content')
    <div class="workspace">
        @isset ($thread)
            <p><a href="{{ route('chat.index') }}">Все диалоги</a></p>
            <h1>{{ $partner }}</h1>
            @include('partials.pagination', ['paginator' => $messages])
            @forelse ($chronologicalMessages as $message)
                <article class="panel">
                    <strong>{{ $message['sender'] }}</strong>
                    <time>{{ $message['time'] }}</time>
                    <p class="message">{{ $message['body'] }}</p>
                </article>
            @empty
                <p>Сообщений пока нет.</p>
            @endforelse
            <form method="post" action="{{ route('chat.send', $thread) }}" class="panel form-stack">
                @csrf
                <label>Сообщение
                    <textarea name="body" maxlength="2000" rows="3" required>{{ old('body') }}</textarea>
                </label>
                <button class="action">Отправить</button>
            </form>
        @else
            <h1>Переписка</h1>
            @forelse ($threads as $item)
                <p class="panel"><a href="{{ route('chat.show', $item['id']) }}">{{ $item['partner'] }}</a></p>
            @empty
                <p>У вас пока нет диалогов.</p>
                @if ($isClient)
                    <a href="{{ route('trainers') }}">Выбрать тренера</a>
                @endif
            @endforelse
            @include('partials.pagination', ['paginator' => $threads])
        @endisset
    </div>
@endsection
