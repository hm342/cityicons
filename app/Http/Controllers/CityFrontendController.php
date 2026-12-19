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
     * Display the City Home Page driven strictly by isolated city data & per-city Icons configuration.
     */
    public function show($slug)
    {
        $city = City::where('slug', strtolower($slug))->where('is_active', true)->firstOrFail();
        $cityId = $city->slug;
        $cityName = $city->name;
        $citySections = PageSections::resolveCitySections($city);

        // 1. Hero Slides: Icons-only city showcase uses city hero settings (no article slides)
        $heroSlides = collect();
        $heroArticle = null;

        // 2. Featured Icons (All published Icons for this city — preserves existing DB records cleanly)
        $featuredIcons = Person::with(['category', 'city'])
            ->published()
            ->where('city_id', $city->id)
            ->orderBy('sort_order')
            ->latest()
            ->take(24)
            ->get();

        // 3. Rising & Article streams removed (Icons-only edition)
        $risingPeople = collect();
        $stories = collect();
        $cityArticlesCount = 0;
        $cityBlogsCount = 0;

        // 4. The List (Strict city alphabetical archive preview)
        $listPeople = Person::with(['category', 'city'])
            ->published()
            ->where('city_id', $city->id)
            ->orderBy('name', 'asc')
            ->take(6)
            ->get();

        // 5. Magazine Editions (Strict city-scoped single rack: up to 3 latest editions)
        $magazineRack = MagazineEdition::with('city')
            ->where('is_active', true)
            ->where('city_id', $city->id)
            ->orderBy('issue_number', 'desc')
            ->latest()
            ->take(3)
            ->get();

        $magazine = $magazineRack->first();

        // 6. Legacy In [City] article stream omitted (Icons-only edition)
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
            'inCityStories'
        ));
    }
}
