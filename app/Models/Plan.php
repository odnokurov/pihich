<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    public const CUSTOM_MONTHS_LIMIT = 12;
    public const CUSTOM_VISITS_LIMIT = 24;

    protected $fillable = ['name', 'kind', 'duration_months', 'visits_limit', 'price_kopecks', 'is_active'];

    public static function priceLimit(string $kind): int
    {
        return $kind === 'custom'
            ? intdiv(4294967295, self::CUSTOM_MONTHS_LIMIT * self::CUSTOM_VISITS_LIMIT)
            : 4294967295;
    }
}
