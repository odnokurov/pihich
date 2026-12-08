<?php

namespace App\Http\Controllers;

use App\Models\Gym;
use App\Models\Plan;
use App\Models\Trainer;
use App\Services\Memberships;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function home(Request $request)
    {
        $gyms = Gym::where('is_active', true)->orderBy('id')->get();
        $trainers = Trainer::where('is_active', true)->whereHas('activeGyms')
            ->with(['user', 'activeGyms'])->orderBy('id')->limit(3)->get();

        return view('index', [
            'gyms' => $gyms,
            'selectedGym' => $gyms->firstWhere('id', $request->integer('gym')) ?? $gyms->first(),
            'plans' => Plan::where('is_active', true)->where('kind', 'fixed')->orderBy('id')->limit(3)->get(),
            'customPlan' => Plan::where('is_active', true)->where('kind', 'custom')->orderBy('id')->first(),
            ...$this->trainerCards($trainers, $request),
        ]);
    }

    public function gyms(Request $request)
    {
        $gyms = Gym::where('is_active', true)->orderBy('id')->get();

        return view('gyms', [
            'gyms' => $gyms,
            'selectedGym' => $gyms->firstWhere('id', $request->integer('gym')) ?? $gyms->first(),
        ]);
    }

    public function trainers(Request $request)
    {
        $gyms = Gym::where('is_active', true)->orderBy('id')->get();
        $gym = $gyms->firstWhere('id', $request->integer('gym'));
        $trainers = Trainer::where('is_active', true)->with(['user', 'activeGyms'])
            ->whereHas('activeGyms', fn ($query) => $query->when($gym, fn ($query) => $query->whereKey($gym->id)))
            ->orderBy('id')->get();

        return view('coaches', [
            'gyms' => $gyms,
            'selectedGym' => $gym,
            ...$this->trainerCards($trainers, $request),
        ]);
    }

    public function trainerShow(Request $request, Trainer $trainer)
    {
        abort_unless($trainer->is_active && $trainer->activeGyms()->exists(), 404);
        $trainer->load(['user', 'activeGyms']);

        return view('trainer', [
            'trainer' => $trainer,
            'canOpenChat' => $request->user()?->role === 'client',
        ]);
    }

    public function plans(Request $request, Memberships $memberships)
    {
        $gyms = Gym::where('is_active', true)->orderBy('id')->get();
        $plans = Plan::where('is_active', true)->orderBy('id')->get();
        $selectedPlan = $plans->firstWhere('id', (int) old('plan_id', $request->integer('plan_id')))
            ?? $plans->firstWhere('kind', 'custom') ?? $plans->first();
        $months = max(1, min(12, (int) old('duration_months', $request->integer('duration_months', 1))));
        $visits = max(1, min(24, (int) old('visits_per_month', $request->integer('visits_per_month', 4))));
        $quote = $selectedPlan ? $memberships->quote($selectedPlan, [
            'duration_months' => $months, 'visits_per_month' => $visits,
        ]) : null;

        return view('subscription', [
            'gyms' => $gyms, 'plans' => $plans,
            'selectedGym' => $gyms->firstWhere('id', (int) old('gym_id', $request->integer('gym_id'))) ?? $gyms->first(),
            'selectedPlan' => $selectedPlan,
            'months' => $months, 'visits' => $visits, 'quote' => $quote,
            'fixedPlans' => $plans->where('kind', 'fixed'),
            'canApply' => ! $request->user() || $request->user()->role === 'client',
            'applicationRoute' => $request->user() ? 'memberships.submit' : 'plans.continue',
        ]);
    }

    public function continueToLogin(Request $request)
    {
        $data = $request->validate([
            'gym_id' => 'required|integer|min:1', 'plan_id' => 'required|integer|min:1',
            'duration_months' => 'nullable|integer|between:1,12',
            'visits_per_month' => 'nullable|integer|between:1,24',
        ]);
        $request->session()->put('flexclub.plan_selection', $data);

        return redirect()->route('login');
    }

    private function trainerCards(Collection $trainers, Request $request): array
    {
        return [
            'trainers' => $trainers,
            'trainerLocations' => $trainers->mapWithKeys(
                fn (Trainer $trainer) => [$trainer->id => $trainer->activeGyms->pluck('name')->implode(' · ')],
            ),
            'canOpenChat' => $request->user()?->role === 'client',
        ];
    }
}
