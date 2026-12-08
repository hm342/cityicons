<?php

namespace App\Http\Controllers;

use App\Models\AdBanner;
use App\Models\Article;
use App\Models\Category;
use App\Models\City;
use App\Models\PageSection;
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
                        'city_news_strip' => 'city_news_strip',
                        'city_showcases' => 'city_showcases',
                        'weddings' => 'articles_grid',
                    ];
                    $catId = null;
                    if (!empty($sec['category_slug'])) {
                        $catId = Category::where('slug', $sec['category_slug'])->value('id');
                    } elseif ($key === 'weddings') {
                        $catId = Category::where('slug', 'weddings')->value('id');
                    }

                    $model = new PageSection([
                        'section_key' => $key,
                        'section_type' => $typeMap[$key] ?? 'articles_grid',
                        'title' => $sec['title'] ?? 'Editorial Section',
                        'layout' => $key === 'city_news_strip' ? 'carousel' : '4col',
                        'category_id' => $catId,
                        'sort_by' => 'latest',
                        'items_limit' => $key === 'city_news_strip' ? 8 : 4,
                        'sort_order' => (int) ($sec['order'] ?? 1),
                        'is_active' => true,
                    ]);
                    if ($catId) {
                        $model->setRelation('category', Category::find($catId));
                    }

                    return $model;
                })->values();
        }

        // Precompute bounded City Showcases data only if a city_showcases section is active
        $hasCityShowcases = $dbSections->contains(fn (PageSection $s): bool => $s->section_type === 'city_showcases');
        $homeCitySections = collect();
        if ($hasCityShowcases) {
            $homeCities = $cities->where('show_on_home', true);
            if ($homeCities->isEmpty()) {
                $homeCities = $cities->filter(
                    fn (City $city): bool => (bool) $city->show_in_nav || $city->is_flagship
                )->take(3);
            }

            $storiesPerCity = max(3, min(12, (int) Setting::get('home_cities_limit', '7')));
            $homeCityIds = $homeCities->pluck('id')->all();

            $articlesByHomeCity = collect();
            if (!empty($homeCityIds)) {
                $articlesByHomeCity = Article::with(['category', 'city'])
                    ->published()
                    ->whereIn('city_id', $homeCityIds)
                    ->latest()
                    ->take(max(24, count($homeCityIds) * $storiesPerCity * 2))
                    ->get()
                    ->groupBy('city_id');
            }

            $homeCitySections = $homeCities->map(function (City $city) use ($articlesByHomeCity, $storiesPerCity): array {
                $articles = ($articlesByHomeCity->get($city->id) ?? collect())->take($storiesPerCity)->values();

                return [
                    'city' => $city,
                    'layout' => $city->home_layout === 'cinema' ? 'cinema' : 'grid',
                    'lead' => $articles->first(),
                    'items' => $articles->slice(1),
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
