<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\City;
use App\Models\MagazineEdition;
use App\Models\Person;
use Illuminate\Http\Request;

class ArticleFrontendController extends Controller
{
    /**
     * Display city-scoped long-form stories feed (e.g. /bhavnagar/stories).
     */
    public function cityStories($citySlug, Request $request)
    {
        $city = City::where('slug', strtolower($citySlug))->where('is_active', true)->firstOrFail();

        $categories = Category::forCity($city->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->unique('slug')
            ->values();
        $cities = City::where('is_active', true)->orderBy('name')->get();

        $query = Article::with(['category', 'city', 'tags'])
            ->published()
            ->where('city_id', $city->id)
            ->latest();

        if ($request->filled('q')) {
            $term = $request->q;
            $escapedTerm = addcslashes($term, '%_');
            $query->where(function ($b) use ($escapedTerm) {
                $b->where('title', 'like', "%{$escapedTerm}%")
                  ->orWhere('excerpt', 'like', "%{$escapedTerm}%")
                  ->orWhere('author_name', 'like', "%{$escapedTerm}%");
            });
        }

        if ($request->filled('category')) {
            $catSlug = $request->category;
            $query->whereHas('category', function ($q) use ($catSlug) {
                $q->where('slug', $catSlug);
            });
        }

        $this->applyArticleTypeFilter($query, $request);

        $stories = $query->paginate(12)->withQueryString();
        $categoryGroups = $this->buildCategoryGroups($city, $request);

        return view('pages.stories', compact('city', 'stories', 'categories', 'cities', 'categoryGroups'));
    }

    /**
     * Display long-form stories feed across all cities.
     */
    public function stories(Request $request)
    {
        $categories = Category::whereNull('city_id')->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $cities = City::where('is_active', true)->orderBy('name')->get();

        $query = Article::with(['category', 'city', 'tags'])
            ->published()
            ->latest();

        if ($request->filled('q')) {
            $term = $request->q;
            $escapedTerm = addcslashes($term, '%_');
            $query->where(function ($b) use ($escapedTerm) {
                $b->where('title', 'like', "%{$escapedTerm}%")
                  ->orWhere('excerpt', 'like', "%{$escapedTerm}%")
                  ->orWhere('author_name', 'like', "%{$escapedTerm}%");
            });
        }

        if ($request->filled('category')) {
            $catSlug = $request->category;
            $query->whereHas('category', function ($q) use ($catSlug) {
                $q->where('slug', $catSlug);
            });
        }

        if ($request->filled('city')) {
            $cSlug = $request->city;
            $query->whereHas('city', function ($q) use ($cSlug) {
                $q->where('slug', $cSlug);
            });
        }

        $this->applyArticleTypeFilter($query, $request);

        $stories = $query->paginate(12)->withQueryString();
        $city = null;
        $categoryGroups = $this->buildCategoryGroups(null, $request);

        return view('pages.stories', compact('city', 'stories', 'categories', 'cities', 'categoryGroups'));
    }

    /**
     * Display city-scoped In [City] local events, culture, and happenings (e.g. /bhavnagar/in-bhavnagar, /mumbai/in-mumbai).
     */
    public function cityInCity(Request $request, $citySlug, $targetCity = null)
    {
        if ($targetCity !== null && strtolower($targetCity) !== strtolower($citySlug)) {
            abort(404);
        }

        $city = City::where('slug', strtolower($citySlug))->where('is_active', true)->firstOrFail();

        $categories = Category::forCity($city->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->unique('slug')
            ->values();

        $query = Article::with(['category', 'city', 'tags'])
            ->published()
            ->where('city_id', $city->id)
            ->latest();

        if ($request->filled('category')) {
            $catSlug = $request->category;
            $query->whereHas('category', function ($q) use ($catSlug) {
                $q->where('slug', $catSlug);
            });
        }

        if ($request->filled('q')) {
            $searchTerm = addcslashes($request->q, '%_');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('excerpt', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('body', 'LIKE', "%{$searchTerm}%");
            });
        }

        $articles = $query->paginate(12)->withQueryString();

        return view('pages.in-city', compact('city', 'articles', 'categories'));
    }

    /**
     * Display a single editorial article by ID or slug.
     */
    public function show(Request $request, $id = null)
    {
        $identifier = $id ?? $request->query('id');

        if (!$identifier) {
            abort(404, 'Article not specified.');
        }

        $article = Article::with(['category', 'city', 'tags'])
            ->published()
            ->where(is_numeric($identifier) ? 'id' : 'slug', $identifier)
            ->firstOrFail();

        // Related stories scoped cleanly to same city first, or category
        $related = Article::with(['category', 'city'])
            ->published()
            ->where('id', '!=', $article->id)
            ->when($article->city_id, fn($q) => $q->where('city_id', $article->city_id))
            ->when($article->category_id && !$article->city_id, fn($q) => $q->where('category_id', $article->category_id))
            ->latest()
            ->take(3)
            ->get();

        return view('article', compact('article', 'related'));
    }

    /**
     * Display a national category-wise editorial page (e.g., /category/fashion).
     */
    public function category(string $slug, Request $request)
    {
        return $this->renderCategoryPage($slug, $request, null);
    }

    /**
     * Display a city-scoped category-wise editorial page (e.g., /bhavnagar/category/fashion).
     */
    public function cityCategory(string $citySlug, string $slug, Request $request)
    {
        $city = City::where('slug', strtolower($citySlug))->where('is_active', true)->firstOrFail();

        return $this->renderCategoryPage($slug, $request, $city);
    }

    /**
     * Shared category hub builder for national (all-city mixed) and city-scoped category pages.
     */
    private function renderCategoryPage(string $slug, Request $request, ?City $city = null)
    {
        $category = Category::where('slug', strtolower($slug))
            ->where('is_active', true)
            ->firstOrFail();

        $categories = Category::forCity($city?->id)->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $matchingCategoryIds = Category::where('slug', $category->slug)
            ->where('is_active', true)
            ->pluck('id');

        $searchTerm = trim((string) $request->input('q', ''));
        $escapedTerm = $searchTerm !== '' ? addcslashes($searchTerm, '%_') : null;

        $baseArticles = Article::with(['category', 'city', 'tags'])
            ->published()
            ->whereIn('category_id', $matchingCategoryIds)
            ->when($city, fn ($q) => $q->where('city_id', $city->id))
            ->when($escapedTerm, function ($query) use ($escapedTerm): void {
                $query->where(function ($b) use ($escapedTerm): void {
                    $b->where('title', 'like', "%{$escapedTerm}%")
                        ->orWhere('excerpt', 'like', "%{$escapedTerm}%")
                        ->orWhere('author_name', 'like', "%{$escapedTerm}%");
                });
            })
            ->latest();

        // Separate distinct editorial streams inside the Category Hub
        $categoryArticles = (clone $baseArticles)->whereIn('type', ['article', 'the-list'])->take(6)->get();
        $categoryBlogs = (clone $baseArticles)->whereIn('type', ['story', 'in-city'])->take(6)->get();
        $articles = (clone $baseArticles)->paginate(12)->withQueryString();

        $categoryPeople = Person::with(['category', 'city'])
            ->published()
            ->whereIn('category_id', $matchingCategoryIds)
            ->when($city, fn ($q) => $q->where('city_id', $city->id))
            ->when($escapedTerm, function ($query) use ($escapedTerm): void {
                $query->where(function ($b) use ($escapedTerm): void {
                    $b->where('name', 'like', "%{$escapedTerm}%")
                        ->orWhere('tagline', 'like', "%{$escapedTerm}%")
                        ->orWhere('city_name', 'like', "%{$escapedTerm}%");
                });
            })
            ->orderBy('sort_order')
            ->latest()
            ->take(6)
            ->get();

        $categoryEditions = MagazineEdition::with(['city', 'category'])
            ->where('is_active', true)
            ->whereIn('category_id', $matchingCategoryIds)
            ->when($city, fn ($q) => $q->where('city_id', $city->id))
            ->when($escapedTerm, function ($query) use ($escapedTerm): void {
                $query->where(function ($b) use ($escapedTerm): void {
                    $b->where('title', 'like', "%{$escapedTerm}%")
                        ->orWhere('description', 'like', "%{$escapedTerm}%");
                });
            })
            ->orderBy('issue_number', 'desc')
            ->take(3)
            ->get();

        $prefix = $city ? "/{$city->slug}" : '';
        $hasIcons = $categoryPeople->contains(fn ($p) => $p->type === 'icon');
        $exploreLinks = [
            'articles' => url("{$prefix}/stories?category={$category->slug}&type=article"),
            'blogs' => url("{$prefix}/stories?category={$category->slug}&type=story"),
            'people' => url("{$prefix}/" . ($hasIcons || $categoryPeople->isEmpty() ? 'icons' : 'rising') . "?category={$category->slug}"),
            'magazine' => url("{$prefix}/magazine?category={$category->slug}"),
        ];

        return view('pages.category', compact(
            'category',
            'categories',
            'articles',
            'categoryArticles',
            'categoryBlogs',
            'categoryPeople',
            'categoryEditions',
            'exploreLinks',
            'city'
        ));
    }

    private function applyArticleTypeFilter($query, Request $request): void
    {
        if (!$request->filled('type')) {
            return;
        }

        $type = strtolower((string) $request->type);
        if ($type === 'article') {
            $query->whereIn('type', ['article', 'the-list']);
        } elseif ($type === 'story' || $type === 'blog') {
            $query->whereIn('type', ['story', 'in-city']);
        } elseif (in_array($type, ['article', 'story', 'in-city', 'the-list'], true)) {
            $query->where('type', $type);
        }
    }

    /**
     * Build category-wise grouped sections when browsing unfiltered stories/articles.
     */
    private function buildCategoryGroups(?City $city, Request $request)
    {
        if ($request->filled('category') || $request->filled('q') || (int) $request->input('page', 1) > 1) {
            return collect();
        }

        $groupCats = Category::forCity($city?->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->unique('slug');

        $selectedCitySlug = $request->filled('city') ? strtolower((string) $request->city) : null;

        return $groupCats->map(function (Category $cat) use ($city, $request, $selectedCitySlug) {
            $catIds = Category::where('slug', $cat->slug)->where('is_active', true)->pluck('id');
            $itemsQuery = Article::with(['category', 'city'])
                ->published()
                ->whereIn('category_id', $catIds)
                ->when($city, fn ($q) => $q->where('city_id', $city->id))
                ->when(!$city && $selectedCitySlug, fn ($q) => $q->whereHas('city', fn ($cq) => $cq->where('slug', $selectedCitySlug)));

            $this->applyArticleTypeFilter($itemsQuery, $request);
            $items = $itemsQuery->latest()->take(4)->get();

            return (object) [
                'category' => $cat,
                'items' => $items,
            ];
        })->filter(fn ($group) => $group->items->isNotEmpty())->values();
    }
}
