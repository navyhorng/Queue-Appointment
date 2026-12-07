<?php

namespace Database\Seeders;

use App\Models\SalonSetting;
use Illuminate\Database\Seeder;

class SalonSettingSeeder extends Seeder
{
    public function run(): void
    {
        SalonSetting::query()->firstOrCreate(
            ['id' => 1],
            [
                'salon_name' => 'QueueKH Beauty Salon',
                'open_time' => '09:00:00',
                'close_time' => '20:00:00',
                'slot_interval_minutes' => 30,
                'max_concurrent_bookings' => 1,
                'cancellation_cutoff_minutes' => 60,
            ],
        );
    }
}
