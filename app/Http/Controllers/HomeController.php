<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\City;
use App\Models\Setting;
use App\Support\PageSections;

class HomeController extends Controller
{
    /**
     * Render the All-India CityIcons Portal homepage driven dynamically by Landing Sections & City controls.
     */
    public function index()
    {
        $landingSections = PageSections::resolveLandingSections();
        $sectionsByKey = collect($landingSections)->keyBy('key');

        $cities = City::where('is_active', true)
            ->orderBy('home_sort_order')
            ->orderByDesc('is_flagship')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // 1. Cover Article for Hero Big Banner
        $coverArticle = null;
        if ($sectionsByKey->get('hero_cover')['enabled'] ?? true) {
            $coverArticle = Article::with(['category', 'city'])->published()->cover()->first()
                ?? Article::with(['category', 'city'])->published()->featured()->latest()->first()
                ?? Article::with(['category', 'city'])->published()->latest()->first();
        }

        // Batch recent published articles once across active cities
        $cityIds = $cities->pluck('id')->all();
        $articlesByCity = collect();
        if (!empty($cityIds)) {
            $articlesByCity = Article::with(['category', 'city'])
                ->published()
                ->whereIn('city_id', $cityIds)
                ->latest()
                ->get()
                ->groupBy('city_id');
        }

        // 2. City News Carousel
        $showNewsStrip = ($sectionsByKey->get('city_news_strip')['enabled'] ?? true)
            && (string) Setting::get('home_show_news_strip', '1') === '1';
        $newsStrip = collect();
        if ($showNewsStrip) {
            foreach ($cities as $city) {
                $cityArt = $articlesByCity->get($city->id)?->first();
                if ($cityArt) {
                    $newsStrip->push($cityArt);
                }
            }
            if ($newsStrip->count() < 8) {
                $extra = Article::with(['category', 'city'])
                    ->published()
                    ->whereNotIn('id', $newsStrip->pluck('id'))
                    ->latest()
                    ->take(8 - $newsStrip->count())
                    ->get();
                $newsStrip = $newsStrip->concat($extra);
            }
        }

        // 3. Dynamic Homepage City Sections (Admin picks 1, 2, or multiple cities + order + layout)
        $showCityShowcases = $sectionsByKey->get('city_showcases')['enabled'] ?? true;
        $homeCitySections = collect();
        if ($showCityShowcases) {
            $homeCities = $cities->where('show_on_home', true);
            if ($homeCities->isEmpty()) {
                $homeCities = $cities->filter(
                    fn (City $city): bool => (bool) $city->show_in_nav || $articlesByCity->has($city->id)
                )->take(3);
            }

            $storiesPerCity = max(3, min(12, (int) Setting::get('home_cities_limit', '7')));

            $homeCitySections = $homeCities->map(function (City $city) use ($articlesByCity, $storiesPerCity): array {
                $articles = ($articlesByCity->get($city->id) ?? collect())->take($storiesPerCity)->values();

                return [
                    'city' => $city,
                    'layout' => $city->home_layout === 'cinema' ? 'cinema' : 'grid',
                    'lead' => $articles->first(),
                    'items' => $articles->slice(1),
                ];
            })->values();
        }

        // 4. Weddings / Featured Category Grid
        $weddingsSection = $sectionsByKey->get('weddings');
        $showWeddings = ($weddingsSection['enabled'] ?? true)
            && (string) Setting::get('home_show_weddings', '1') === '1';
        $weddingsCategorySlug = $weddingsSection['category_slug'] ?? null;
        $weddingTargetSlugs = $weddingsCategorySlug
            ? [$weddingsCategorySlug]
            : ['weddings', 'celebrations'];

        $weddingArticles = $showWeddings
            ? Article::with(['category', 'city'])
                ->published()
                ->whereHas('category', fn ($q) => $q->whereIn('slug', $weddingTargetSlugs))
                ->latest()
                ->take(4)
                ->get()
            : collect();

        return view('home', compact(
            'cities',
            'landingSections',
            'coverArticle',
            'newsStrip',
            'homeCitySections',
            'weddingArticles'
        ));
    }
}
