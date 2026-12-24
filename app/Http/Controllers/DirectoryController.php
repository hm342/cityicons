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
     * Redirect legacy City Rising URL permanently to City Icons Directory.
     */
    public function cityRising($citySlug, Request $request)
    {
        return redirect()->route('city.icons', ['city' => strtolower($citySlug)], 301);
    }

    /**
     * Redirect legacy National Rising URL permanently to Icons Directory.
     */
    public function rising(Request $request)
    {
        return redirect()->route('icons', [], 301);
    }

    /**
     * Shared renderer for Icons directory views (National or City-scoped).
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
            ->when($city, fn ($q) => $q->where('city_id', $city->id))
            ->orderBy('sort_order')
            ->latest();

        if ($request->filled('category')) {
            $catIds = Category::forCity($city?->id)
                ->where('slug', strtolower((string) $request->category))
                ->where('is_active', true)
                ->pluck('id');
            $query->inCategories($catIds);
        }

        $people = $query->paginate(12)->withQueryString();
        $lead = $people->first();

        $categoryGroups = collect();
        $uncategorizedPeople = collect();
        if (!$request->filled('category') && (int) $request->input('page', 1) === 1) {
            $catIdsBySlug = Category::where('is_active', true)->get(['id', 'slug'])->groupBy('slug');
            $categoryGroups = $categories->map(function (Category $cat) use ($city, $catIdsBySlug) {
                $catIds = ($catIdsBySlug->get($cat->slug) ?? collect())->pluck('id');
                $items = Person::with(['category', 'categories', 'city'])
                    ->published()
                    ->inCategories($catIds)
                    ->when($city, fn ($q) => $q->where('city_id', $city->id))
                    ->orderBy('sort_order')
                    ->latest()
                    ->take(24)
                    ->get();

                return (object) [
                    'category' => $cat,
                    'items' => $items,
                ];
            })->filter(fn ($group) => $group->items->isNotEmpty())->values();

            if ($categoryGroups->count() > 1) {
                $groupedIds = $categoryGroups->flatMap(fn ($g) => $g->items->pluck('id'))->unique()->values()->all();
                $uncategorizedPeople = Person::with(['category', 'city', 'tags'])
                    ->published()
                    ->when($city, fn ($q) => $q->where('city_id', $city->id))
                    ->when(!empty($groupedIds), fn ($q) => $q->whereNotIn('id', $groupedIds))
                    ->orderBy('sort_order')
                    ->latest()
                    ->take(24)
                    ->get();
            }
        }

        return view('pages.icons', compact('city', 'people', 'lead', 'categories', 'categoryGroups', 'uncategorizedPeople'));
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
            ->when($hasExplicitFilter, fn ($q) => $q->where('year', $selectedYear)->where('month', $selectedMonth))
            ->when(!$hasExplicitFilter && $availableArchives->isNotEmpty(), function ($q) use ($selectedYear, $selectedMonth): void {
                $q->where('year', $selectedYear)->where('month', $selectedMonth);
            })
            ->orderBy('name', 'asc')
            ->get();

        $undatedEntries = collect();
        if (!$hasExplicitFilter && $availableArchives->isNotEmpty()) {
            $undatedEntries = Person::with(['category', 'city'])
                ->published()
                ->when($city, fn($q) => $q->where('city_id', $city->id))
                ->whereNull('year')
                ->orderBy('name', 'asc')
                ->take(24)
                ->get();
        }

        if ($entries->isEmpty() && $undatedEntries->isEmpty() && !$hasExplicitFilter) {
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
            'undatedEntries',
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
        $person = Person::with(['category', 'categories', 'city', 'tags'])
            ->published()
            ->where(function ($q) use ($slug) {
                $q->where('slug', $slug);
                if (is_numeric($slug)) {
                    $q->orWhere('id', (int) $slug);
                }
            })
            ->firstOrFail();

        $relatedArticles = collect();

        // More Icons in same city
        $morePeople = Person::with(['category', 'city'])
            ->published()
            ->where('id', '!=', $person->id)
            ->when($person->city_id, fn($q) => $q->where('city_id', $person->city_id))
            ->latest()
            ->take(4)
            ->get();

        return view('pages.person', compact('person', 'relatedArticles', 'morePeople'));
    }
}
