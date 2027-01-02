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
     * Redirect legacy city stories feed permanently to city Icons Directory.
     */
    public function cityStories($citySlug, Request $request)
    {
        $query = $request->filled('category') ? ['category' => $request->category] : [];

        return redirect()->route('city.icons', array_merge(['city' => strtolower($citySlug)], $query), 301);
    }

    /**
     * Redirect legacy National stories feed permanently to Icons Directory.
     */
    public function stories(Request $request)
    {
        $query = $request->filled('category') ? ['category' => $request->category] : [];

        return redirect()->route('icons', $query, 301);
    }

    /**
     * Redirect legacy In [City] dispatch route permanently to city Icons Directory.
     */
    public function cityInCity(Request $request, $citySlug, $targetCity = null)
    {
        if ($targetCity !== null && strtolower($targetCity) !== strtolower($citySlug)) {
            abort(404);
        }

        return redirect()->route('city.icons', ['city' => strtolower($citySlug)], 301);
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
            ->where(ctype_digit((string) $identifier) ? 'id' : 'slug', $identifier)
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
        // Also scope Category lookup to active city + national so city-exclusive categories don't leak across cities
        $category = Category::forCity($city?->id)
            ->where('slug', strtolower($slug))
            ->where('is_active', true)
            ->firstOrFail();

        $categories = Category::forCity($city?->id)->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $matchingCategoryIds = Category::where('slug', $category->slug)
            ->where('is_active', true)
            ->pluck('id');

        $searchTerm = trim((string) $request->input('q', ''));
        $escapedTerm = $searchTerm !== '' ? addcslashes($searchTerm, '\\%_') : null;

        $categoryArticles = collect();
        $categoryBlogs = collect();
        $articles = collect();

        $categoryPeople = Person::with(['category', 'categories', 'city'])
            ->published()
            ->inCategories($matchingCategoryIds)
            ->when($city, fn ($q) => $q->where('city_id', $city->id))
            ->when($escapedTerm, function ($query) use ($escapedTerm): void {
                $query->where(function ($b) use ($escapedTerm): void {
                    $b->where('name', 'like', "%{$escapedTerm}%")
                        ->orWhere('tagline', 'like', "%{$escapedTerm}%")
                        ->orWhere('profession', 'like', "%{$escapedTerm}%")
                        ->orWhereHas('city', fn ($cq) => $cq->where('name', 'like', "%{$escapedTerm}%"));
                });
            })
            ->orderBy('sort_order')
            ->latest()
            ->take(24)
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
        $exploreLinks = [
            'people' => url("{$prefix}/icons?category={$category->slug}"),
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
}
