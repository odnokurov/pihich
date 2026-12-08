<?php

namespace App\Models;

use App\Services\Memberships;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class TrainingSlot extends Model
{
    protected $fillable = ['trainer_id', 'gym_id', 'title', 'starts_at', 'ends_at', 'capacity', 'is_active'];

    protected $casts = ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime'];

    public function trainer()
    {
        return $this->belongsTo(Trainer::class);
    }

    public function gym()
    {
        return $this->belongsTo(Gym::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'slot_id');
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_active', true)
            ->whereHas('gym', fn ($gym) => $gym->where('is_active', true))
            ->whereHas('trainer.activeGyms', fn ($gym) => $gym->whereColumn('gyms.id', 'training_slots.gym_id'))
            ->whereHas('trainer', fn ($trainer) => $trainer->where('is_active', true));
    }


    public static function monthCalendar(CarbonImmutable $month, Collection $slots): array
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
}
