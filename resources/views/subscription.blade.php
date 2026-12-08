@extends('layout')
@section('title', 'Абонементы')
@push('styles')
    <link rel="stylesheet" href="{{ asset('style/subscription.css') }}">
@endpush
@push('scripts')
    <script src="{{ asset('js/plans.js') }}" defer></script>
@endpush
@section('content')
    <section class="custom-subscription-section workspace">
        <h1 class="custom-title">Выберите абонемент</h1>
        @if (!$selectedGym || !$selectedPlan)
            <p>Сейчас нет доступных филиалов или тарифов.</p>
        @else
            <form class="custom-card form-stack" id="plan-form" method="post" action="{{ route($applicationRoute) }}">
                @csrf
                <label>Филиал
                    <select name="gym_id" required>
                        @foreach ($gyms as $gym)
                            <option value="{{ $gym->id }}" @selected($gym->id === $selectedGym->id)>{{ $gym->address }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Тариф
                    <select name="plan_id" required>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}" data-kind="{{ $plan->kind }}" data-price="{{ $plan->price_kopecks }}"
                                    data-months="{{ $plan->duration_months }}" data-visits="{{ $plan->visits_limit }}"
                                @selected($plan->id === $selectedPlan->id)>{{ $plan->name }}</option>
                        @endforeach
                    </select>
                </label>
                <fieldset class="form-stack" id="plan-options" @if($selectedPlan->kind !== 'custom') hidden @endif>
                    <legend>Настройте абонемент</legend>
                    <div class="slider-block">
                        <label class="slider-label" for="visits-per-month">Тренировок в месяц</label>
                        <div class="slider-container">
                            <input type="range" class="custom-slider" id="visits-per-month" name="visits_per_month" min="1" max="24" value="{{ $visits }}" required>
                            <div class="slider-values">
                                <span>1</span>
                                <output for="visits-per-month">{{ $visits }}</output>
                                <span>24</span>
                            </div>
                        </div>
                    </div>
                    <div class="slider-block">
                        <label class="slider-label" for="duration-months">Месяцев</label>
                        <div class="slider-container">
                            <input type="range" class="custom-slider" id="duration-months" name="duration_months" min="1" max="12" value="{{ $months }}" required>
                            <div class="slider-values">
                                <span>1</span>
                                <output for="duration-months">{{ $months }}</output>
                                <span>12</span>
                            </div>
                        </div>
                    </div>
                </fieldset>
                <p id="plan-summary" aria-live="polite">Срок {{ $quote['duration_months'] ? $quote['duration_months'].' мес.' : '1 день' }} · Тренировок {{ $quote['visits_limit'] }}</p>
                <p class="total-price" id="plan-price" aria-live="polite">{{ number_format($quote['price_kopecks'] / 100, $quote['price_kopecks'] % 100 ? 2 : 0, ',', ' ') }} ₽</p>
                @if ($canApply)
                    <button class="action">{{ auth()->guest() ? 'Войти для оформления' : 'Подать заявку' }}</button>
                @endif
            </form>
            <h2 class="section-title">Готовые абонементы</h2>
            @include('partials.plan-cards', ['plans' => $fixedPlans])
        @endif
    </section>
@endsection
