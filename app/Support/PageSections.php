<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use App\Models\Article;
use App\Models\City;
use App\Models\MagazineEdition;
use App\Models\Person;
use App\Models\Setting;

class PageSections
{
    /**
     * Default Landing Page section definitions.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function landingDefaults(): array
    {
        return [
            'hero_cover' => [
                'key' => 'hero_cover',
                'admin_label' => 'Cover Feature Hero Banner',
                'title' => "India's Living Record of Icons.",
                'enabled' => true,
                'order' => 1,
            ],
            'featured_icons_strip' => [
                'key' => 'featured_icons_strip',
                'admin_label' => 'Featured Icons Across India',
                'title' => 'Featured Icons · Across India',
                'enabled' => true,
                'order' => 2,
            ],
            'city_showcases' => [
                'key' => 'city_showcases',
                'admin_label' => 'Dynamic City Showcases (1, 2 or Multiple Cities)',
                'title' => 'City Editions',
                'enabled' => true,
                'order' => 3,
            ],
        ];
    }

    /**
     * Resolve sorted Landing Page sections merged with stored settings.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function resolveLandingSections(): array
    {
        $defaults = self::landingDefaults();
        $raw = Setting::get('landing_sections');
        $stored = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
        if (!is_array($stored)) {
            $stored = [];
        }

        $merged = [];
        foreach ($defaults as $key => $def) {
            $override = is_array($stored[$key] ?? null) ? $stored[$key] : [];
            $merged[$key] = array_merge($def, $override);
            $merged[$key]['enabled'] = (bool) ($merged[$key]['enabled'] ?? true);
            $merged[$key]['order'] = (int) ($merged[$key]['order'] ?? $def['order']);
        }

        uasort($merged, fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        return array_values($merged);
    }

    /**
     * Canonical City Single-Page section definitions.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function cityDefaults(string $cityName = '{City}'): array
    {
        return [
            'hero' => [
                'key' => 'hero',
                'admin_label' => 'City Hero Banner',
                'anchor' => '#sec-hero',
                'nav_label' => 'City Overview',
                'title' => "{$cityName}, Documented.",
                'subtitle' => 'City Edition',
                'enabled' => true,
                'show_in_nav' => true,
                'order' => 1,
            ],
            'manifesto' => [
                'key' => 'manifesto',
                'admin_label' => 'Editorial Manifesto Block',
                'anchor' => '#sec-manifesto',
                'nav_label' => 'Manifesto',
                'title' => 'A city is shaped by its people.',
                'subtitle' => "{$cityName} Icons is an independent platform documenting credible people, meaningful journeys and lasting contributions connected to {$cityName}.",
                'enabled' => true,
                'show_in_nav' => true,
                'order' => 2,
            ],
            'featured_icons' => [
                'key' => 'featured_icons',
                'admin_label' => 'Featured Icons Showcase',
                'anchor' => '#sec-featured-icons',
                'nav_label' => 'Icons Directory',
                'title' => "People shaping {$cityName} and beyond.",
                'subtitle' => 'Explore established professionals, creators, entrepreneurs, artists, athletes and changemakers whose work deserves a place in the city’s permanent record.',
                'enabled' => true,
                'show_in_nav' => true,
                'order' => 3,
            ],
            'the_list' => [
                'key' => 'the_list',
                'admin_label' => 'The List Monthly Archive',
                'anchor' => '#sec-the-list',
                'nav_label' => 'The List',
                'title' => 'A month in Icons.',
                'subtitle' => "The List is a monthly archive of selected Icon profiles published by {$cityName} Icons. Names are presented alphabetically. It is not a ranking, competition or award.",
                'enabled' => true,
                'show_in_nav' => true,
                'order' => 4,
            ],
            'magazine' => [
                'key' => 'magazine',
                'admin_label' => 'Digital Magazine Feature',
                'anchor' => '#sec-magazine',
                'nav_label' => 'Magazine',
                'title' => 'Editions designed to last beyond the feed.',
                'subtitle' => 'Selected Icon profiles, verified journeys and defining works presented through a curated digital edition.',
                'enabled' => true,
                'show_in_nav' => true,
                'order' => 5,
            ],
            'closing' => [
                'key' => 'closing',
                'admin_label' => 'Closing Manifesto Footer Note',
                'anchor' => '#sec-closing',
                'nav_label' => 'Closing Note',
                'title' => 'Not every achievement needs loud attention.',
                'subtitle' => 'Some deserve permanence.',
                'enabled' => true,
                'show_in_nav' => false,
                'order' => 6,
            ],
        ];
    }

    /**
     * Resolve sorted section configs for a specific City Edition.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function resolveCitySections(City $city): array
    {
        $defaults = self::cityDefaults($city->name);
        $stored = is_array($city->page_sections) ? $city->page_sections : [];

        $merged = [];
        foreach ($defaults as $key => $def) {
            $override = is_array($stored[$key] ?? null) ? $stored[$key] : [];
            $row = array_merge($def, $override);
            $row['enabled'] = (bool) ($row['enabled'] ?? true);
            $row['show_in_nav'] = (bool) ($row['show_in_nav'] ?? $def['show_in_nav']);
            $row['order'] = (int) ($row['order'] ?? $def['order']);
            $row['nav_label'] = str_ireplace(['{City}', '{city}'], $city->name, (string) $row['nav_label']);
            $row['title'] = str_ireplace(['{City}', '{city}'], $city->name, (string) $row['title']);
            $row['subtitle'] = str_ireplace(['{City}', '{city}'], $city->name, (string) $row['subtitle']);
            $merged[$key] = $row;
        }

        uasort($merged, fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        return $merged;
    }

    /**
     * Determine which fixed City Edition sections currently have published data.
     *
     * @return array<string, bool>
     */
    public static function citySectionAvailability(City $city): array
    {
        return Cache::remember("city_section_avail_{$city->id}", 300, function () use ($city): array {
            $hasIcons = Person::published()
                ->where('city_id', $city->id)
                ->exists();

            $hasMagazine = MagazineEdition::where('is_active', true)
                ->where('city_id', $city->id)
                ->exists();

            return [
                'hero' => true,
                'manifesto' => true,
                'featured_icons' => $hasIcons,
                'the_list' => $hasIcons,
                'magazine' => $hasMagazine,
                'closing' => true,
            ];
        });
    }
}
