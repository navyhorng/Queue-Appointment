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
                'name_km' => 'កក់សក់ និងផ្លុំម៉ូដសក់',
                'description' => 'Relaxing scalp wash, conditioning treatment, and styling blow dry.',
                'description_km' => 'កក់សម្អាតសក់ ម៉ាស្សាស្បែកក្បាល លាបក្រែមបន្ទន់សក់ រួចផ្លុំសក់ឱ្យចេញជាម៉ូដ។',
                'price' => 8.00,
                'duration_minutes' => 30,
                'is_active' => true,
            ],
            [
                'name' => 'Signature Haircut & Styling',
                'name_km' => 'កាត់សក់ និងរៀបម៉ូដសក់',
                'description' => 'Consultation, precision haircut, wash, and finish styling.',
                'description_km' => 'ប្រឹក្សាអំពីម៉ូដសក់ដែលសមនឹងអ្នក កាត់តម្រឹមសក់ កក់សក់ និងរៀបម៉ូដសក់។',
                'price' => 15.00,
                'duration_minutes' => 45,
                'is_active' => true,
            ],
            [
                'name' => 'Deep Nourishing Facial',
                'name_km' => 'ថែបំប៉នស្បែកមុខយ៉ាងជ្រៅ',
                'description' => 'Cleansing, exfoliation, hydration mask, and soothing facial massage.',
                'description_km' => 'សម្អាតស្បែកមុខ ជម្រុះកោសិកាស្បែកចាស់ បិទម៉ាសផ្តល់សំណើម និងម៉ាស្សាមុខថ្នមៗ។',
                'price' => 25.00,
                'duration_minutes' => 60,
                'is_active' => true,
            ],
            [
                'name' => 'Classic Gel Manicure',
                'name_km' => 'ថែទាំក្រចកដៃ និងលាបពណ៌ជែល',
                'description' => 'Nail shaping, cuticle care, and long-lasting gel polish.',
                'description_km' => 'កាត់តម្រឹមក្រចកដៃ ថែទាំស្បែកជុំវិញក្រចក និងលាបពណ៌ជែលដែលជាប់បានយូរ។',
                'price' => 12.00,
                'duration_minutes' => 45,
                'is_active' => true,
            ],
            [
                'name' => 'Keratin Smooth Hair Treatment',
                'name_km' => 'អប់សក់ដោយកេរ៉ាទីន',
                'description' => 'Intensive smoothing treatment for silky, frizz-free hair.',
                'description_km' => 'បំប៉នសក់ដោយកេរ៉ាទីន ដើម្បីឱ្យសក់ទន់រលោង និងកាត់បន្ថយសក់សំពោង។',
                'price' => 45.00,
                'duration_minutes' => 90,
                'is_active' => true,
            ],
            [
                'name' => 'Classic Pedicure',
                'name_km' => 'ថែទាំក្រចកជើង',
                'description' => 'Classic care for neat, well-shaped toenails.',
                'description_km' => 'ថែទាំ និងតម្រឹមក្រចកជើងឱ្យស្អាត និងមានរាងសមសួន។',
                'price' => 12.00,
                'duration_minutes' => 45,
                'is_active' => true,
            ],
            [
                'name' => 'Hair Coloring',
                'name_km' => 'លាបពណ៌សក់',
                'description' => 'Refresh your current hair color or choose a new shade with your stylist.',
                'description_km' => 'លាបពណ៌សក់ចាស់ឱ្យស្រស់ឡើងវិញ ឬជ្រើសរើសពណ៌ថ្មីជាមួយជាងសក់។',
                'price' => 35.00,
                'duration_minutes' => 90,
                'is_active' => true,
            ],
        ];

        foreach ($services as $service) {
            $record = Service::query()->firstOrCreate(
                ['name' => $service['name']],
                $service,
            );

            $record->name_km ??= $service['name_km'];
            if ($record->description === $service['description']) {
                $record->description_km ??= $service['description_km'];
            }
            if ($record->isDirty()) {
                $record->save();
            }

            // Only translate matching historical names, preserving booking timestamps and terms.
            $record->appointments()
                ->where('service_name_snapshot', $record->name)
                ->whereNull('service_name_km_snapshot')
                ->toBase()
                ->update(['service_name_km_snapshot' => $record->name_km]);
        }
    }
}
