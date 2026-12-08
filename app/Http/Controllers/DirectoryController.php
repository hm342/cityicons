<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\Category;
use App\Models\City;
use Illuminate\Http\Request;

class DirectoryController extends Controller
{
    /**
     * Display City-scoped Icons Directory (e.g. /bhavnagar/icons).
     */
    public function cityIcons($citySlug, Request $request)
    {
        $city = City::where('slug', strtolower($citySlug))->where('is_active', true)->firstOrFail();

        return $this->renderDirectory('icons', $city, $request);
    }

    /**
     * Display National All-India Icons Directory (/icons).
     */
    public function icons(Request $request)
    {
        return $this->renderDirectory('icons', null, $request);
    }

    /**
     * Display City-scoped Rising Stars Directory (e.g. /bhavnagar/rising).
     */
    public function cityRising($citySlug, Request $request)
    {
        $city = City::where('slug', strtolower($citySlug))->where('is_active', true)->firstOrFail();

        return $this->renderDirectory('rising', $city, $request);
    }

    /**
     * Display National All-India Rising Stars Directory (/rising).
     */
    public function rising(Request $request)
    {
        return $this->renderDirectory('rising', null, $request);
    }

    /**
     * Shared renderer for Icons and Rising directory views (National or City-scoped).
     */
    protected function renderDirectory(string $tier, ?City $city, Request $request)
    {
        $categories = Category::forCity($city?->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->unique('slug')
            ->values();

        $query = Person::with(['category', 'city', 'tags'])
            ->published()
            ->when($city, fn($q) => $q->where('city_id', $city->id))
            ->when($tier === 'icons', fn($q) => $q->icons(), fn($q) => $q->rising())
            ->orderBy('sort_order')
            ->latest();

        if ($request->filled('category')) {
            $catIds = Category::where('slug', $request->category)->pluck('id');
            $query->inCategories($catIds);
        }

        $people = $query->paginate(12)->withQueryString();
        $lead = $people->first();

        $categoryGroups = collect();
        if (!$request->filled('category') && (int) $request->input('page', 1) === 1) {
            $catIdsBySlug = Category::where('is_active', true)->get(['id', 'slug'])->groupBy('slug');
            $categoryGroups = $categories->map(function (Category $cat) use ($city, $tier, $catIdsBySlug) {
                $catIds = ($catIdsBySlug->get($cat->slug) ?? collect())->pluck('id');
                $items = Person::with(['category', 'categories', 'city'])
                    ->published()
                    ->inCategories($catIds)
                    ->when($city, fn ($q) => $q->where('city_id', $city->id))
                    ->when($tier === 'icons', fn ($q) => $q->icons(), fn ($q) => $q->rising())
                    ->orderBy('sort_order')
                    ->latest()
                    ->take(6)
                    ->get();

                return (object) [
                    'category' => $cat,
                    'items' => $items,
                ];
            })->filter(fn ($group) => $group->items->isNotEmpty())->values();
        }

        return view($tier === 'icons' ? 'pages.icons' : 'pages.rising', compact('city', 'people', 'lead', 'categories', 'categoryGroups'));
    }

    /**
     * Display City-scoped The List monthly archive (e.g. /bhavnagar/the-list).
     */
    public function cityTheList($citySlug, Request $request)
    {
        $city = City::where('slug', strtolower($citySlug))->where('is_active', true)->firstOrFail();

        return $this->renderTheList($city, $request);
    }

    /**
     * Display National All-India The List monthly archive (/the-list).
     */
    public function theList(Request $request)
    {
        return $this->renderTheList(null, $request);
    }

    /**
     * Shared monthly archive renderer (National or City-scoped).
     */
    protected function renderTheList(?City $city, Request $request)
    {
        $availableArchives = Person::published()
            ->when($city, fn($q) => $q->where('city_id', $city->id))
            ->whereNotNull('year')
            ->whereNotNull('month')
            ->select('year', 'month')
            ->distinct()
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->get();

        $defaultArchive = $availableArchives->first();
        $hasExplicitFilter = $request->filled('year') || $request->filled('month');

        $selectedYear = (int) $request->input('year', $defaultArchive->year ?? date('Y'));
        $selectedMonth = (int) $request->input('month', $defaultArchive->month ?? date('n'));

        $entries = Person::with(['category', 'city'])
            ->published()
            ->when($city, fn($q) => $q->where('city_id', $city->id))
            ->where('year', $selectedYear)
            ->where('month', $selectedMonth)
            ->orderBy('name', 'asc')
            ->get();

        if ($entries->isEmpty() && !$hasExplicitFilter && $availableArchives->isEmpty()) {
            $entries = Person::with(['category', 'city'])
                ->published()
                ->when($city, fn($q) => $q->where('city_id', $city->id))
                ->orderBy('name', 'asc')
                ->take(24)
                ->get();
        }

        return view('pages.the-list', compact(
            'city',
            'entries',
            'selectedYear',
            'selectedMonth',
            'availableArchives'
        ));
    }

    /**
     * Display dedicated profile page for an Icon / Person.
     */
    public function showPerson($slug)
    {
        $person = Person::with(['category', 'city', 'tags'])
            ->published()
            ->where(function ($q) use ($slug) {
                $q->where('slug', $slug);
                if (is_numeric($slug)) {
                    $q->orWhere('id', (int) $slug);
                }
            })
            ->firstOrFail();

        // Related stories scoped cleanly to the person's city (and category when available)
        $relatedArticles = \App\Models\Article::with(['category', 'city'])
            ->published()
            ->when($person->city_id, fn($q) => $q->where('city_id', $person->city_id))
            ->when($person->category_id, fn($q) => $q->where('category_id', $person->category_id))
            ->latest()
            ->take(3)
            ->get();

        // More profiles in same city and tier
        $morePeople = Person::with(['category', 'city'])
            ->published()
            ->where('id', '!=', $person->id)
            ->when($person->city_id, fn($q) => $q->where('city_id', $person->city_id))
            ->when($person->type, fn($q) => $q->where('type', $person->type))
            ->latest()
            ->take(4)
            ->get();

        return view('pages.person', compact('person', 'relatedArticles', 'morePeople'));
    }
}
