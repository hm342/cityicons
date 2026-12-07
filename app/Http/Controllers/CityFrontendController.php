<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\City;
use App\Models\MagazineEdition;
use App\Models\Person;
use App\Support\PageSections;

class CityFrontendController extends Controller
{
    /**
     * Display the City Home Page driven strictly by isolated city data & per-city section configuration.
     */
    public function show($slug)
    {
        $city = City::where('slug', strtolower($slug))->where('is_active', true)->firstOrFail();
        $cityId = $city->slug;
        $cityName = $city->name;
        $citySections = PageSections::resolveCitySections($city);

        // 1. Hero Slides (Up to 3 featured articles strictly for this city)
        $heroSlides = Article::with(['category', 'tags', 'city'])
            ->published()
            ->where('city_id', $city->id)
            ->where('is_featured', true)
            ->latest()
            ->take(3)
            ->get();

        if ($heroSlides->count() < 3) {
            $moreSlides = Article::with(['category', 'tags', 'city'])
                ->published()
                ->where('city_id', $city->id)
                ->whereNotIn('id', $heroSlides->pluck('id'))
                ->latest()
                ->take(3 - $heroSlides->count())
                ->get();
            $heroSlides = $heroSlides->concat($moreSlides);
        }

        $heroArticle = $heroSlides->first();

        // 2. Featured Icons (Strict city + icon tier)
        $featuredIcons = Person::with(['category', 'city'])
            ->published()
            ->where('city_id', $city->id)
            ->where(function ($q): void {
                $q->where('type', 'icon')->orWhereNull('type');
            })
            ->orderBy('sort_order')
            ->latest()
            ->take(5)
            ->get();

        // 3. Rising (Strict city + rising tier)
        $risingPeople = Person::with(['category', 'city'])
            ->published()
            ->where('city_id', $city->id)
            ->where('type', 'rising')
            ->orderBy('sort_order')
            ->latest()
            ->take(5)
            ->get();

        // 4. Stories & Articles counts (Strict city articles excluding hero slides already displayed, falling back to published articles if total <= heroSlides)
        $excludeArticleIds = $heroSlides->pluck('id')->all();
        $stories = Article::with(['category', 'tags', 'city'])
            ->published()
            ->where('city_id', $city->id)
            ->when(!empty($excludeArticleIds), fn ($q) => $q->whereNotIn('id', $excludeArticleIds))
            ->latest()
            ->take(5)
            ->get();

        if ($stories->isEmpty()) {
            $stories = Article::with(['category', 'tags', 'city'])
                ->published()
                ->where('city_id', $city->id)
                ->latest()
                ->take(5)
                ->get();
        }

        $cityArticlesCount = Article::published()
            ->where('city_id', $city->id)
            ->whereIn('type', ['article', 'the-list'])
            ->count();

        $cityBlogsCount = Article::published()
            ->where('city_id', $city->id)
            ->whereIn('type', ['story', 'in-city'])
            ->count();

        // 5. The List (Strict city alphabetical archive preview)
        $listPeople = Person::with(['category', 'city'])
            ->published()
            ->where('city_id', $city->id)
            ->orderBy('name', 'asc')
            ->take(6)
            ->get();

        // 6. Magazine Editions (Strict city-scoped single rack: up to 3 latest editions)
        $magazineRack = MagazineEdition::with('city')
            ->where('is_active', true)
            ->where('city_id', $city->id)
            ->orderBy('issue_number', 'desc')
            ->latest()
            ->take(3)
            ->get();

        $magazine = $magazineRack->first();

        // 7. In [City] (Strict city events/culture/dispatch)
        $inCityStories = Article::with(['category', 'tags', 'city'])
            ->published()
            ->where('city_id', $city->id)
            ->whereHas('category', function ($q): void {
                $q->whereIn('slug', ['events', 'culture', 'places', 'dispatch', 'in-city']);
            })
            ->latest()
            ->take(6)
            ->get();

        if ($inCityStories->count() < 6) {
            $moreInCity = Article::with(['category', 'tags', 'city'])
                ->published()
                ->where('city_id', $city->id)
                ->whereNotIn('id', $inCityStories->pluck('id'))
                ->latest()
                ->take(6 - $inCityStories->count())
                ->get();
            $inCityStories = $inCityStories->concat($moreInCity);
        }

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
            'inCityStories'
        ));
    }
}
