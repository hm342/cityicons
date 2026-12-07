<?php

namespace Database\Seeders;

use App\Models\MediaKit;
use Illuminate\Database\Seeder;

class MediaKitSeeder extends Seeder
{
    public function run(): void
    {
        if (MediaKit::query()->exists()) {
            return;
        }

        $defaults = [
            [
                'city_id' => null,
                'title' => '2026 CityIcons Media Kit',
                'description' => "Explore CityIcons' flagship city portfolios, editorial franchises, print & digital placements, and key commercial opportunities—all in one place.",
                'button_label' => 'Download Now',
                'pdf_path' => null,
                'cover_image' => '/samples/media-kits/all-india-kit-cover.jpg',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'city_id' => null,
                'title' => '2026 City Editions Media Kit',
                'description' => 'City edition print schedules, digital launches, architectural spotlights, cultural salons, and regional partnership rates.',
                'button_label' => 'Download Now',
                'pdf_path' => null,
                'cover_image' => '/samples/media-kits/city-editions-kit-cover.jpg',
                'sort_order' => 2,
                'is_active' => true,
            ],
        ];

        foreach ($defaults as $row) {
            MediaKit::create($row);
        }
    }
}
