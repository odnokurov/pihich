@extends('layout')
@section('title', 'Личный кабинет')
@push('styles')
    <link rel="stylesheet" href="{{ asset('style/cabinet.css') }}">
@endpush
@section('content')
    <div class="workspace client-cabinet">
        <div class="profile-header">
            <span class="profile-avatar"><img src="{{ asset('images/anon.png') }}" alt=""></span>
            <h1 class="profile-name">{{ $clientName }}</h1>
        </div>
        <nav aria-label="Разделы кабинета" class="filter cabinet-nav">
            <a href="#memberships">Абонементы</a>
            <a href="#schedule">Расписание</a>
            <a href="#bookings">Мои тренировки</a>
            <a href="#history">История посещений</a>
            <a href="{{ route('chat.index') }}">Чат</a>
        </nav>
        <section id="memberships" class="date-list">
            <div class="cabinet-heading">
                <h2>Заявки и абонементы</h2>
                <a class="action" href="{{ route('plans') }}">Выбрать абонемент</a>
            </div>
            @forelse ($applications as $application)
                <article class="profile-card">
                    <h3 class="subscription-badge">{{ $application['plan'] }} · {{ $application['gym'] }}</h3>
                    <p>{{ $application['statusLabel'] }} · {{ $application['price'] }} ₽ · Лимит {{ $application['limit'] }}</p>
                    @if ($application['status'] === 'approved')
                        <p>{{ $application['start'] }} — {{ $application['end'] }} (дата окончания не входит в срок)</p>
                        <div class="subscription-stats">
                            <p class="stat-item"><span class="stat-label">Остаток тренировок:</span> <strong class="stat-value">{{ $application['remaining'] }}</strong></p>
                        </div>
                    @elseif ($application['status'] === 'rejected')
                        <p>Причина отказа: {{ $application['reason'] }}</p>
                    @endif
                </article>
            @empty
                <p class="profile-card">У вас пока нет заявок.</p>
            @endforelse
            @include('partials.pagination', ['paginator' => $applications])
        </section>
        <section id="schedule" class="date-list">
            <h2>Расписание тренировок</h2>
            @if ($gym)
                <form class="filter" method="get" action="{{ route('cabinet') }}#schedule">
                    <input type="hidden" name="month" value="{{ $calendar['month'] }}">
                    <label>Филиал
                        <select name="gym">
                            @foreach ($gyms as $item)
                                <option value="{{ $item->id }}" @selected($item->id === $gym->id)>{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="action">Показать</button>
                </form>
                <div class="calendar">
                    <div class="calendar-header">
                        <a class="nav-arrow" aria-label="Предыдущий месяц" href="{{ route('cabinet', ['gym' => $gym->id, 'month' => $calendar['previous']]) }}#schedule">‹</a>
                        <strong class="month-year">{{ $calendar['label'] }}</strong>
                        <a class="nav-arrow" aria-label="Следующий месяц" href="{{ route('cabinet', ['gym' => $gym->id, 'month' => $calendar['next']]) }}#schedule">›</a>
                    </div>
                    <table class="calendar-table" aria-label="Календарь тренировок">
                        <thead><tr>@foreach (['Пн','Вт','Ср','Чт','Пт','Сб','Вс'] as $weekday)<th scope="col">{{ $weekday }}</th>@endforeach</tr></thead>
                        <tbody>
                        @foreach ($calendar['weeks'] as $week)
                            <tr>
                                @foreach ($week as $cell)
                                    <td>
                                        @if ($cell && $cell['hasSlots'])
                                            <span class="calendar-day">
                                                <a href="#day-{{ $cell['day'] }}" aria-label="{{ $cell['day'] }} число, тренировки">{{ $cell['day'] }}</a>
                                                <span class="calendar-tip" role="tooltip">
                                                    @foreach ($calendar['days'][$cell['day']]['slots']->take(3) as $slot)
                                                        <span class="calendar-tip-row">
                                                            <strong>{{ $slot['start'] }}</strong> · {{ $slot['title'] }}
                                                            <em>{{ $slot['places'] ? 'свободно мест: '.$slot['places'] : 'мест нет' }}</em>
                                                        </span>
                                                    @endforeach
                                                    @if ($calendar['days'][$cell['day']]['slots']->count() > 3)
                                                        <span class="calendar-tip-row calendar-tip-more">и ещё {{ $calendar['days'][$cell['day']]['slots']->count() - 3 }}</span>
                                                    @endif
                                                </span>
                                            </span>
                                        @elseif ($cell)
                                            {{ $cell['day'] }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @forelse ($calendar['days'] as $day => $schedule)
                    <section id="day-{{ $day }}" class="date-list">
                        <h3>{{ $schedule['label'] }}</h3>
                        @foreach ($schedule['slots'] as $slot)
                            <article class="panel">
                                <h4>{{ $slot['title'] }}</h4>
                                <p>{{ $slot['start'] }} — {{ $slot['end'] }} · {{ $slot['trainer'] }}</p>
                                <p>Свободных мест: {{ $slot['places'] }}</p>
                                <form method="post" action="{{ route('bookings.book', $slot['id']) }}">
                                    @csrf
                                    <button class="action" @disabled(!$slot['places'])>Записаться</button>
                                </form>
                            </article>
                        @endforeach
                    </section>
                @empty
                    <p>В этом месяце нет предстоящих тренировок в выбранном зале.</p>
                @endforelse
            @else
                <p>Нет доступных филиалов.</p>
            @endif
        </section>
        <section id="bookings" class="date-list">
            <h2>Мои тренировки</h2>
            @forelse ($bookings as $booking)
                <article class="panel">
                    <h3>{{ $booking['title'] }}</h3>
                    <p>{{ $booking['date'] }} · {{ $booking['gym'] }} · {{ $booking['status'] }}</p>
                    @if ($booking['canCancel'])
                        <form method="post" action="{{ route('bookings.cancel', $booking['id']) }}">@csrf <button class="action">Отменить запись</button></form>
                    @endif
                </article>
            @empty
                <p>У вас пока нет записей.</p>
            @endforelse
            @include('partials.pagination', ['paginator' => $bookings])
        </section>
        <section id="history" class="date-list">
            <h2>История посещений</h2>
            @forelse ($history as $booking)
                <article class="panel">
                    <h3>{{ $booking['title'] }}</h3>
                    <p>{{ $booking['date'] }} · {{ $booking['gym'] }}</p>
                </article>
            @empty
                <p>Посещённых тренировок пока нет.</p>
            @endforelse
            @include('partials.pagination', ['paginator' => $history])
        </section>
    </div>
@endsection
