<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Gym;
use App\Models\MembershipRequest;
use App\Models\TrainingSlot;
use App\Services\Memberships;
use App\Services\TrainingBookings;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $client = $request->user();
        $now = now();
        $today = CarbonImmutable::today(Memberships::TIMEZONE);
        $gyms = Gym::where('is_active', true)->orderBy('id')->get();
        $gym = $gyms->firstWhere('id', $request->integer('gym')) ?? $gyms->first();
        $selectedMonth = $request->query('month');
        $month = is_string($selectedMonth) && preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D', $selectedMonth)
            ? CarbonImmutable::parse("$selectedMonth-01", Memberships::TIMEZONE)
            : $today->startOfMonth();

        $slots = $gym ? TrainingSlot::available()->where('gym_id', $gym->id)
            ->where('starts_at', '>', $now)
            ->where('starts_at', '>=', $month->utc())
            ->where('starts_at', '<', $month->addMonth()->utc())
            ->with('trainer.user')->withCount(['bookings as occupied' => fn ($query) => $query->consuming()])
            ->orderBy('starts_at')->get() : collect();

        $applications = MembershipRequest::where('user_id', $client->id)->with(['gym', 'plan'])
            ->withCount(['bookings as used_visits' => fn ($query) => $query->consuming()])
            ->latest('id')->paginate(10, ['*'], 'applications')->withQueryString()
            ->through(fn (MembershipRequest $application) => [
                'plan' => $application->plan->name,
                'gym' => $application->gym->name,
                'status' => $application->status,
                'statusLabel' => match ($application->status) {
                    'pending' => 'На рассмотрении',
                    'approved' => 'Одобрена',
                    'rejected' => 'Отклонена',
                },
                'price' => number_format($application->price_kopecks / 100, 2, ',', ' '),
                'limit' => $application->visits_limit,
                'remaining' => max(0, $application->visits_limit - $application->used_visits),
                'start' => $application->start_on,
                'end' => $application->end_on,
                'reason' => $application->rejection_reason,
            ]);

        $bookingRow = fn (Booking $booking) => [
            'id' => $booking->id,
            'title' => $booking->slot->title,
            'date' => $booking->slot->starts_at->setTimezone(Memberships::TIMEZONE)->format('d.m.Y H:i'),
            'gym' => $booking->slot->gym->name,
            'status' => Booking::STATUS_LABELS[$booking->status],
            'canCancel' => $booking->status === 'booked' && $booking->slot->starts_at->gt($now),
        ];

        $bookings = Booking::where('user_id', $client->id)->where('status', '!=', 'attended')
            ->with('slot.gym')->latest('id')->paginate(10, ['*'], 'bookings')->withQueryString()->through($bookingRow);

        $history = Booking::where('user_id', $client->id)->where('status', 'attended')
            ->with('slot.gym')->latest('attended_at')->paginate(10, ['*'], 'history')->withQueryString()->through($bookingRow);

        return view('cabinet', [
            ...compact('gyms', 'gym', 'applications', 'bookings', 'history'),
            'clientName' => $client->name,
            'calendar' => $this->calendar($month, $slots),
        ]);
    }

    private function calendar(CarbonImmutable $month, Collection $slots): array
    {
        $days = $slots->groupBy(fn (TrainingSlot $slot) => $slot->starts_at->setTimezone(Memberships::TIMEZONE)->day)
            ->map(fn (Collection $items, int $day) => [
                'label' => $month->day($day)->format('d.m.Y'),
                'slots' => $items->map(fn (TrainingSlot $slot) => [
                    'id' => $slot->id,
                    'title' => $slot->title,
                    'start' => $slot->starts_at->setTimezone(Memberships::TIMEZONE)->format('H:i'),
                    'end' => $slot->ends_at->setTimezone(Memberships::TIMEZONE)->format('H:i'),
                    'trainer' => $slot->trainer->user->name,
                    'places' => max(0, $slot->capacity - $slot->occupied),
                ]),
            ]);

        $cells = array_fill(0, $month->dayOfWeekIso - 1, null);
        for ($day = 1; $day <= $month->daysInMonth; $day++) {
            $cells[] = ['day' => $day, 'hasSlots' => $days->has($day)];
        }
        $cells = array_pad($cells, (int) ceil(count($cells) / 7) * 7, null);

        return [
            'month' => $month->format('Y-m'),
            'label' => $month->locale('ru')->isoFormat('MMMM YYYY'),
            'previous' => $month->subMonth()->format('Y-m'),
            'next' => $month->addMonth()->format('Y-m'),
            'weeks' => array_chunk($cells, 7),
            'days' => $days,
        ];
    }

    public function submit(Request $request, Memberships $memberships)
    {
        $data = $request->validate([
            'gym_id' => 'required|integer|min:1',
            'plan_id' => 'required|integer|min:1',
            'duration_months' => 'nullable|integer',
            'visits_per_month' => 'nullable|integer',
        ]);

        $memberships->submit($request->user(), $data);

        return redirect()->route('cabinet', ['gym' => $data['gym_id']])->with('status', 'Заявка отправлена.');
    }

    public function book(Request $request, TrainingSlot $slot, TrainingBookings $bookings)
    {
        $bookings->book($slot, $request->user());

        return back()->with('status', 'Тренировка забронирована.');
    }

    public function cancel(Request $request, Booking $booking, TrainingBookings $bookings)
    {
        $bookings->cancel($booking, $request->user());

        return back()->with('status', 'Запись отменена. Тренировка возвращена в абонемент.');
    }
}
