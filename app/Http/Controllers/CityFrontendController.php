<?php

namespace App\Http\Controllers;

use App\Models\AdBanner;
use App\Models\City;
use App\Models\MagazineEdition;
use App\Models\Person;
use App\Support\PageSections;

class CityFrontendController extends Controller
{
    /**
     * Display the City Home Page driven strictly by isolated city data & per-city Icons configuration.
     */
    public function show($slug)
    {
        $city = City::where('slug', strtolower($slug))->where('is_active', true)->firstOrFail();
        $cityId = $city->slug;
        $cityName = $city->name;
        $citySections = PageSections::resolveCitySections($city);

        // 1. Hero Slides: Query published hero-enabled Icons directly for this city (shuffled per reload, up to 6 slides)
        $heroSlides = Person::with(['category', 'city'])
            ->published()
            ->where('city_id', $city->id)
            ->where('show_in_hero', true)
            ->whereNotNull('hero_image')
            ->where('hero_image', '!=', '')
            ->get()
            ->shuffle()
            ->take(6)
            ->values();
        $heroArticle = null;

        // 2. Featured Icons for Street Views & Most Recent (shuffled on every load)
        $featuredIcons = Person::with(['category', 'city'])
            ->published()
            ->where('city_id', $city->id)
            ->latest()
            ->take(60)
            ->get()
            ->shuffle()
            ->values();

        // 3. Rising, Article & City-page The List streams removed (Icons-only edition)
        $risingPeople = collect();
        $stories = collect();
        $cityArticlesCount = 0;
        $cityBlogsCount = 0;
        $listPeople = collect();

        // 5. Magazine Editions (Strict city-scoped single rack: up to 3 latest editions)
        $magazineRack = MagazineEdition::with('city')
            ->where('is_active', true)
            ->where('city_id', $city->id)
            ->orderBy('issue_number', 'desc')
            ->latest()
            ->take(3)
            ->get();

        $magazine = $magazineRack->first();

        // 6. City-scoped and city-placement Advertisements
        $adBanners = AdBanner::with('article')
            ->active()
            ->where(function ($q) use ($city): void {
                $q->where('city_id', $city->id)
                    ->orWhere(function ($sub): void {
                        $sub->whereNull('city_id')->whereIn('placement', ['all', 'city']);
                    });
            })
            ->whereIn('placement', ['all', 'city'])
            ->orderByRaw('CASE WHEN city_id = ? THEN 0 ELSE 1 END', [$city->id])
            ->inRandomOrder()
            ->limit(6)
            ->get()
            ->filter(fn (AdBanner $ad): bool => !$ad->isPaidArticle() || ($ad->article && $ad->article->status === 'published' && !$ad->article->trashed() && (!$ad->article->published_at || $ad->article->published_at->lte(now()))))
            ->values();

        $inCityStories = collect();

        return view('city', compact(
            'city',
            'cityId',
            'cityName',
            'citySections',
            'heroArticle',
            'heroSlides',
            'featuredIcons',
            'risingPeople',
            'stories',
            'cityArticlesCount',
            'cityBlogsCount',
            'listPeople',
            'magazine',
            'magazineRack',
            'adBanners',
            'inCityStories'
        ));
    }
}
