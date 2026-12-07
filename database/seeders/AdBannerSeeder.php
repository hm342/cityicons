<?php

namespace Database\Seeders;

use App\Models\AdBanner;
use Illuminate\Database\Seeder;

class AdBannerSeeder extends Seeder
{
    public function run(): void
    {
        $banners = [
            [
                'brand_name' => 'NILAMBAGH PALACE',
                'caption' => 'Heritage Hospitality & Royal Architecture',
                'cta_label' => 'Partner With Us',
                'image_one' => '/samples/ads/nilambagh-1.jpg',
                'image_two' => '/samples/ads/nilambagh-2.jpg',
                'target_url' => '/advertise',
                'placement' => 'all',
            ],
            [
                'brand_name' => 'SAURASHTRA ATELIER',
                'caption' => 'Artisanal Textiles & Handloom Craft',
                'cta_label' => 'Explore Collaboration',
                'image_one' => '/samples/ads/atelier-1.jpg',
                'image_two' => '/samples/ads/atelier-2.jpg',
                'target_url' => '/advertise',
                'placement' => 'all',
            ],
            [
                'brand_name' => 'CITYICONS STUDIO',
                'caption' => 'Bespoke Brand Storytelling Across India',
                'cta_label' => 'Request Media Kit',
                'image_one' => '/samples/ads/studio-1.jpg',
                'image_two' => '/samples/ads/studio-2.jpg',
                'target_url' => '/advertise',
                'placement' => 'home',
            ],
        ];

        foreach ($banners as $row) {
            AdBanner::updateOrCreate(
                ['brand_name' => $row['brand_name']],
                array_merge($row, ['is_active' => true])
            );
        }
    }
}
