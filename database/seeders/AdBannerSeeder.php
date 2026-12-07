<?php

namespace Database\Seeders;

use App\Models\AdBanner;
use Illuminate\Database\Seeder;

class AdBannerSeeder extends Seeder
{
    public function run(): void
    {
        if (AdBanner::count() > 0) {
            return;
        }

        $banners = [
            [
                'brand_name' => 'NILAMBAGH PALACE',
                'caption' => 'Heritage Hospitality & Royal Architecture',
                'cta_label' => 'Partner With Us',
                'image_one' => '/storage/brands/BusDIYUCXnwkq7ULqD0Y0ErgrYNa9ftLjXBZY6Zb.png',
                'image_two' => '/storage/brands/FBiCxBcjLf5ZuEFGGm2BhlxVx2zMfWLu5jgPJxoS.png',
                'target_url' => '/advertise',
                'placement' => 'all',
            ],
            [
                'brand_name' => 'SAURASHTRA ATELIER',
                'caption' => 'Artisanal Textiles & Handloom Craft',
                'cta_label' => 'Explore Collaboration',
                'image_one' => '/storage/brands/i26zzuyWq5c9cCDzDmEIdSmBOVa3zRNMkAmybvf2.png',
                'image_two' => '/storage/brands/tYlAhnGaCaBfYt3WWc3gxJpHBydMJEcldEo3q41v.png',
                'target_url' => '/advertise',
                'placement' => 'all',
            ],
            [
                'brand_name' => 'CITYICONS STUDIO',
                'caption' => 'Bespoke Brand Storytelling Across India',
                'cta_label' => 'Request Media Kit',
                'image_one' => '/storage/cities/4maOzXdZXynAQNlmF2IAttTeaVpykK1xCDRA8Zqv.png',
                'image_two' => '/storage/cities/QosZXxilsuLda40iAJwj1dyKo6sibua3ivTeHt9c.png',
                'target_url' => '/advertise',
                'placement' => 'home',
            ],
        ];

        foreach ($banners as $row) {
            AdBanner::create(array_merge($row, ['is_active' => true]));
        }
    }
}
