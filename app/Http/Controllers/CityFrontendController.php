<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Article;
use App\Models\Person;
use App\Models\Brand;
use App\Models\MagazineEdition;

class CityFrontendController extends Controller
{
    /**
     * Display the City Home Page (Matching PDF Pages 4, 5, 6 Editorial Blueprint).
     */
    public function show($slug)
    {
        $city = City::where('slug', strtolower($slug))->where('is_active', true)->firstOrFail();
        $cityId = $city->slug;
        $cityName = $city->name;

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
            ->where(function ($q) {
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

        // 4. Stories (Strict city articles excluding hero slides already displayed)
        $excludeArticleIds = $heroSlides->pluck('id')->all();
        $stories = Article::with(['category', 'tags', 'city'])
            ->published()
            ->where('city_id', $city->id)
            ->when(!empty($excludeArticleIds), fn($q) => $q->whereNotIn('id', $excludeArticleIds))
            ->latest()
            ->take(5)
            ->get();

        // 5. The List (Strict city alphabetical archive preview)
        $listPeople = Person::with(['category', 'city'])
            ->published()
            ->where('city_id', $city->id)
            ->orderBy('name', 'asc')
            ->take(6)
            ->get();

        // 6. Magazine Edition (Strict city-scoped digital magazine)
        $magazine = MagazineEdition::where('is_active', true)
            ->where('city_id', $city->id)
            ->orderBy('issue_number', 'desc')
            ->latest()
            ->first();

        // 7. In [City] (Strict city events/culture/dispatch, falling back only to other articles of this same city)
        $inCityStories = Article::with(['category', 'tags', 'city'])
            ->published()
            ->where('city_id', $city->id)
            ->whereHas('category', function ($q) {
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

        // 8. Featured Brands (City brands or nationwide partner brands)
        $brands = Brand::where('is_active', true)
            ->where(function ($q) use ($city) {
                $q->where('city_id', $city->id)->orWhereNull('city_id');
            })
            ->orderBy('sort_order')
            ->take(4)
            ->get();

        return view('city', compact(
            'city',
            'cityId',
            'cityName',
            'heroArticle',
            'heroSlides',
            'featuredIcons',
            'risingPeople',
            'stories',
            'listPeople',
            'magazine',
            'inCityStories',
            'brands'
        ));
    }
}
