<?php

namespace Database\Seeders;

use App\Models\HubSystem;
use Illuminate\Database\Seeder;

class HubSystemSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'slug' => 'shipping-erp-local',
                'project_key' => 'shipping-erp',
                'name' => 'Shipping ERP (Local)',
                'base_url' => 'https://shipping-erp.test',
                'enabled' => true,
                'color' => '#0f766e',
                'tags' => ['local', 'erp', 'laravel12'],
                'notes' => 'نظام Shipping-ERP الحالي — يحتاج app/Monitor على المشروع',
            ],
            [
                'slug' => 'shipping-erp-production',
                'project_key' => 'shipping-erp',
                'name' => 'Shipping ERP (Production)',
                'base_url' => 'https://erp.intellij-app.com',
                'enabled' => false,
                'color' => '#0f766e',
                'tags' => ['production', 'erp'],
                'notes' => 'فعّل بعد نشر موديل Monitor على السيرفر',
            ],
            [
                'slug' => 'shipping-local',
                'project_key' => 'shipping',
                'name' => 'Shipping ERP (Local)',
                'base_url' => 'https://shipping.test',
                'enabled' => true,
                'color' => '#38bdf8',
                'tags' => ['local'],
                'notes' => 'أضف نسخة production من الواجهة برابط السيرفر',
            ],
            [
                'slug' => 'vinstack-lite-local',
                'project_key' => 'vinstack-lite',
                'name' => 'VinStack Lite (Local)',
                'base_url' => 'https://vinstack-lite.test',
                'enabled' => true,
                'color' => '#34d399',
                'tags' => ['local'],
            ],
            [
                'slug' => 'wa-queue-local',
                'project_key' => 'wa-queue',
                'name' => 'WA Queue (Local)',
                'base_url' => 'https://wa-queue.test',
                'enabled' => true,
                'color' => '#fbbf24',
                'tags' => ['local'],
            ],
            [
                'slug' => 'pos-local',
                'project_key' => 'pos',
                'name' => 'POS (Local)',
                'base_url' => 'https://pos.test',
                'enabled' => true,
                'color' => '#fb923c',
                'tags' => ['local'],
            ],
            [
                'slug' => 'copart-placeholder',
                'project_key' => 'copart',
                'name' => 'Copart (عيّن URL)',
                'base_url' => 'https://example.com',
                'enabled' => false,
                'color' => '#f472b6',
                'tags' => ['needs-url'],
                'notes' => 'عدّل base_url من إدارة الأنظمة — يمكن إضافة أكثر من نسخة',
            ],
            [
                'slug' => 'carsale-placeholder',
                'project_key' => 'carsale',
                'name' => 'Car Sale (عيّن URL)',
                'base_url' => 'https://example.com',
                'enabled' => false,
                'color' => '#a78bfa',
                'tags' => ['needs-url'],
                'notes' => 'عدّل base_url من إدارة الأنظمة — يمكن إضافة أكثر من نسخة',
            ],
        ];

        foreach ($rows as $row) {
            HubSystem::query()->updateOrCreate(
                ['slug' => $row['slug']],
                array_merge([
                    'poll_interval_sec' => 60,
                    'timeout_sec' => 12,
                ], $row)
            );
        }
    }
}
