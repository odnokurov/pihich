<article class="coach-card coach-card-link">
    <a class="stretched-link" href="{{ route('trainers.show', $trainer) }}"
       aria-label="Подробнее о тренере {{ $trainer->user->name }}"></a>
    <div class="coach-image-wrapper">
        <img src="{{ asset($trainer->photo_path ?: 'images/anon.png') }}" alt="" class="coach-image">
    </div>
    <h3 class="coach-name">{{ $trainer->user->name }}</h3>
    <p>{{ $trainer->specialty }}</p>
    <p class="coach-location">{{ $trainerLocations[$trainer->id] }}</p>
    @if ($trainer->bio)
        <p>{{ $trainer->bio }}</p>
    @endif
    @if ($canOpenChat)
        <form method="post" action="{{ route('chat.open', $trainer) }}">@csrf <button class="action">Написать</button></form>
    @endif
</article>
