<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class Trainer extends Model
{
    protected $fillable = ['user_id', 'specialty', 'bio', 'photo_path', 'is_active'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function gyms()
    {
        return $this->belongsToMany(Gym::class, 'trainer_gym')->withPivot('is_active')->withTimestamps();
    }

    public function activeGyms()
    {
        return $this->gyms()->wherePivot('is_active', true)->where('gyms.is_active', true);
    }

    public function saveCard(array $data): self
    {
        DB::beginTransaction();

        try {
            $trainer = $this->exists
                ? static::query()->lockForUpdate()->findOrFail($this->id)
                : $this;

            try {
                $trainer->fill($data)->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['user_id' => 'У этой учётной записи уже есть карточка.']);
            }

            $selected = collect($data['gyms'] ?? [])->map(fn ($id) => (int) $id)->unique();
            $trainer->gyms()->syncWithoutDetaching(
                $trainer->gyms()->pluck('gyms.id')->merge($selected)
                    ->mapWithKeys(fn ($id) => [$id => ['is_active' => $selected->contains($id)]])
                    ->all(),
            );

            DB::commit();
        } catch (Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }

        return $trainer;
    }
}
