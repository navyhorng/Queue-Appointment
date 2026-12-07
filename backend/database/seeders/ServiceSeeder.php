<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'name' => 'Hair Wash & Blow Dry',
                'description' => 'Relaxing scalp wash, conditioning treatment, and styling blow dry.',
                'price' => 8.00,
                'duration_minutes' => 30,
                'is_active' => true,
            ],
            [
                'name' => 'Signature Haircut & Styling',
                'description' => 'Consultation, precision haircut, wash, and finish styling.',
                'price' => 15.00,
                'duration_minutes' => 45,
                'is_active' => true,
            ],
            [
                'name' => 'Deep Nourishing Facial',
                'description' => 'Cleansing, exfoliation, hydration mask, and soothing facial massage.',
                'price' => 25.00,
                'duration_minutes' => 60,
                'is_active' => true,
            ],
            [
                'name' => 'Classic Gel Manicure',
                'description' => 'Nail shaping, cuticle care, and long-lasting gel polish.',
                'price' => 12.00,
                'duration_minutes' => 45,
                'is_active' => true,
            ],
            [
                'name' => 'Keratin Smooth Hair Treatment',
                'description' => 'Intensive smoothing treatment for silky, frizz-free hair.',
                'price' => 45.00,
                'duration_minutes' => 90,
                'is_active' => true,
            ],
        ];

        foreach ($services as $service) {
            Service::query()->firstOrCreate(
                ['name' => $service['name']],
                $service,
            );
        }
    }
}
