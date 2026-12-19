<?php

namespace App\Http\Controllers;

use App\Models\AdBanner;
use App\Models\Category;
use App\Models\City;
use App\Models\PageSection;
use App\Models\Person;
use App\Models\Setting;
use App\Support\PageSections;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    /**
     * Render the All-India CityIcons Portal homepage driven dynamically by PageSections & City controls.
     */
    public function index()
    {
        $cities = City::where('is_active', true)
            ->orderBy('home_sort_order')
            ->orderByDesc('is_flagship')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Resolve configurable Homepage PageSections (DB rows first; legacy landing_sections fallback when empty)
        $dbSections = Schema::hasTable('page_sections') && PageSection::whereNull('page_id')->exists()
            ? PageSection::with(['category', 'city', 'article'])
                ->homepage()
                ->active()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
            : collect();

        if ($dbSections->isEmpty()) {
            $dbSections = collect(PageSections::resolveLandingSections())
                ->filter(fn (array $s): bool => (bool) ($s['enabled'] ?? true))
                ->map(function (array $sec): PageSection {
                    $key = $sec['key'] ?? 'custom';
                    $typeMap = [
                        'hero_cover' => 'hero_banner',
                        'featured_icons_strip' => 'people_directory',
                        'city_showcases' => 'city_showcases',
                    ];

                    return new PageSection([
                        'section_key' => $key,
                        'section_type' => $typeMap[$key] ?? 'people_directory',
                        'title' => $sec['title'] ?? 'Icons Directory',
                        'layout' => '4col',
                        'category_id' => null,
                        'sort_by' => 'latest',
                        'items_limit' => $key === 'featured_icons_strip' ? 8 : 4,
                        'sort_order' => (int) ($sec['order'] ?? 1),
                        'is_active' => true,
                    ]);
                })->values();
        } else {
            // Icons-only mode: omit legacy article/weddings sections and remap legacy dispatch strip to Icons without altering DB
            $dbSections = $dbSections
                ->reject(fn (PageSection $sec): bool => $sec->section_key === 'weddings' || $sec->section_type === 'articles_grid')
                ->map(function (PageSection $sec): PageSection {
                    if ($sec->section_type === 'city_news_strip') {
                        $sec->section_type = 'people_directory';
                        $sec->title = 'Featured Icons · Across India';
                        $sec->cta_label = 'Explore All Icons';
                        $sec->cta_url = '/icons';
                    }

                    return $sec;
                })
                ->values();
        }

        // Precompute bounded City Showcases data driven strictly by City Icons
        $hasCityShowcases = $dbSections->contains(fn (PageSection $s): bool => $s->section_type === 'city_showcases');
        $homeCitySections = collect();
        if ($hasCityShowcases) {
            $homeCities = $cities->where('show_on_home', true);
            if ($homeCities->isEmpty()) {
                $homeCities = $cities->filter(
                    fn (City $city): bool => (bool) $city->show_in_nav || $city->is_flagship
                )->take(3);
            }

            $iconsPerCity = max(3, min(12, (int) Setting::get('home_cities_limit', '7')));
            $homeCityIds = $homeCities->pluck('id')->all();

            $iconsByHomeCity = collect();
            if (!empty($homeCityIds)) {
                $iconsByHomeCity = Person::with(['category', 'city'])
                    ->published()
                    ->whereIn('city_id', $homeCityIds)
                    ->orderBy('sort_order')
                    ->latest()
                    ->take(max(24, count($homeCityIds) * $iconsPerCity * 2))
                    ->get()
                    ->groupBy('city_id');
            }

            $homeCitySections = $homeCities->map(function (City $city) use ($iconsByHomeCity, $iconsPerCity): array {
                $icons = ($iconsByHomeCity->get($city->id) ?? collect())->take($iconsPerCity)->values();

                return [
                    'city' => $city,
                    'layout' => $city->home_layout === 'cinema' ? 'cinema' : 'grid',
                    'lead' => $icons->first(),
                    'items' => $icons->slice(1),
                ];
            })->values();
        }

        $context = [
            'cities' => $cities,
            'homeCitySections' => $homeCitySections,
        ];

        $homepageSections = $dbSections->map(function (PageSection $sec) use ($context): array {
            return [
                'section' => $sec,
                'data' => $sec->resolveData($context),
            ];
        })->values();

        $adBanners = Schema::hasTable('ad_banners')
            ? AdBanner::with('article')
                ->active()
                ->whereNull('city_id')
                ->whereIn('placement', ['all', 'home'])
                ->inRandomOrder()
                ->limit(10)
                ->get()
            : collect();

        return view('home', compact('cities', 'homepageSections', 'homeCitySections', 'adBanners'));
    }
}
