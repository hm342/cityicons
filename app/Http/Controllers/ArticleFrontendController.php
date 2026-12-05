<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\City;
use Illuminate\Http\Request;

class ArticleFrontendController extends Controller
{
    /**
     * Display city-scoped long-form stories feed (e.g. /bhavnagar/stories).
     */
    public function cityStories($citySlug, Request $request)
    {
        $city = City::where('slug', strtolower($citySlug))->where('is_active', true)->firstOrFail();

        $categories = Category::orderBy('name')->get();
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

        $stories = $query->paginate(12)->withQueryString();

        return view('pages.stories', compact('city', 'stories', 'categories', 'cities'));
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

        $stories = $query->paginate(12)->withQueryString();
        $city = null;

        return view('pages.stories', compact('city', 'stories', 'categories', 'cities'));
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

        $categories = Category::orderBy('name')->get();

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
     * Shared category page builder for national and city-scoped category archives.
     */
    private function renderCategoryPage(string $slug, Request $request, ?City $city = null)
    {
        $category = Category::where('slug', strtolower($slug))
            ->where('is_active', true)
            ->firstOrFail();

        $categories = Category::forCity($city?->id)->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        $query = Article::with(['category', 'city', 'tags'])
            ->published()
            ->where('category_id', $category->id)
            ->when($city, fn ($q) => $q->where('city_id', $city->id))
            ->latest();

        if ($request->filled('q')) {
            $escapedTerm = addcslashes((string) $request->q, '%_');
            $query->where(function ($b) use ($escapedTerm): void {
                $b->where('title', 'like', "%{$escapedTerm}%")
                    ->orWhere('excerpt', 'like', "%{$escapedTerm}%")
                    ->orWhere('author_name', 'like', "%{$escapedTerm}%");
            });
        }

        $articles = $query->paginate(12)->withQueryString();

        return view('pages.category', compact('category', 'categories', 'articles', 'city'));
    }
}
