<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'salon_name',
    'open_time',
    'close_time',
    'slot_interval_minutes',
    'max_concurrent_bookings',
    'cancellation_cutoff_minutes',
])]
class SalonSetting extends Model
{
    public const TIMEZONE = 'Asia/Phnom_Penh';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'slot_interval_minutes' => 'integer',
            'max_concurrent_bookings' => 'integer',
            'cancellation_cutoff_minutes' => 'integer',
        ];
    }

    public static function current(): self
    {
        return self::query()->orderBy('id')->first() ?? self::create([
            'salon_name' => 'QueueKH Beauty Salon',
            'open_time' => '09:00:00',
            'close_time' => '20:00:00',
            'slot_interval_minutes' => 30,
            'max_concurrent_bookings' => 1,
            'cancellation_cutoff_minutes' => 60,
        ]);
    }
}
