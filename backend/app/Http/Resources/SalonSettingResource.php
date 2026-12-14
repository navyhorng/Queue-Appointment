<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\SalonSetting
 */
class SalonSettingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'salon_name' => $this->salon_name,
            'open_time' => substr((string) $this->open_time, 0, 5),
            'close_time' => substr((string) $this->close_time, 0, 5),
            'slot_interval_minutes' => $this->slot_interval_minutes,
            'max_concurrent_bookings' => $this->max_concurrent_bookings,
            'cancellation_cutoff_minutes' => $this->cancellation_cutoff_minutes,
            'timezone' => \App\Models\SalonSetting::TIMEZONE,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
