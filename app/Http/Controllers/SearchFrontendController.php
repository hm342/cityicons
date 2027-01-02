<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\City;
use App\Models\Person;
use Illuminate\Http\Request;

class SearchFrontendController extends Controller
{
    /**
     * Search across documented Icons, active Cities, and Categories.
     * Fully parameterized to guarantee protection against SQL injection.
     */
    public function search(Request $request)
    {
        $term = trim((string) $request->input('q', ''));
        $citySlug = strtolower(trim((string) $request->input('city', '')));
        $selectedCity = $citySlug !== ''
            ? City::where('slug', $citySlug)->where('is_active', true)->first()
            : null;

        $isJson = $request->wantsJson() || $request->has('json');
        $matchedCities = collect();
        $matchedCategories = collect();
        $people = collect();

        $activeCities = $isJson
            ? collect()
            : City::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $activeCategories = $isJson
            ? collect()
            : Category::with('city')
                ->forCity($selectedCity?->id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->unique('slug')
                ->values();

        if ($term !== '') {
            $escapedTerm = addcslashes($term, '\\%_');
            $like = "%{$escapedTerm}%";

            $matchedCities = City::where('is_active', true)
                ->where(function ($q) use ($like): void {
                    $q->where('name', 'like', $like)
                        ->orWhere('state', 'like', $like)
                        ->orWhere('tagline', 'like', $like);
                })
                ->orderBy('sort_order')
                ->orderBy('name')
                ->take(6)
                ->get();

            $matchedCategories = Category::with('city')
                ->forCity($selectedCity?->id)
                ->where('is_active', true)
                ->where(function ($q) use ($like): void {
                    $q->where('name', 'like', $like)
                        ->orWhere('description', 'like', $like);
                })
                ->orderBy('sort_order')
                ->orderBy('name')
                ->take(8)
                ->get()
                ->unique('slug')
                ->values();

            $peopleQuery = Person::with(['category', 'categories', 'city'])
                ->published()
                ->when($selectedCity, fn ($q) => $q->where('city_id', $selectedCity->id))
                ->where(function ($q) use ($like): void {
                    $q->where('name', 'like', $like)
                        ->orWhere('profession', 'like', $like)
                        ->orWhere('tagline', 'like', $like)
                        ->orWhere('organization', 'like', $like)
                        ->orWhere('bio', 'like', $like)
                        ->orWhereHas('city', function ($cq) use ($like): void {
                            $cq->where('is_active', true)
                                ->where(fn ($sq) => $sq->where('name', 'like', $like)->orWhere('state', 'like', $like));
                        })
                        ->orWhereHas('category', fn ($cq) => $cq->where('is_active', true)->where('name', 'like', $like))
                        ->orWhereHas('categories', fn ($cq) => $cq->where('is_active', true)->where('name', 'like', $like));
                })
                ->orderBy('sort_order')
                ->latest();

            if ($isJson) {
                $totalPeople = (clone $peopleQuery)->count();
                $jsonPeople = $peopleQuery->take(6)->get();

                return response()->json([
                    'articles' => [],
                    'total_people' => $totalPeople,
                    'cities' => $matchedCities->take(3)->map(fn (City $c): array => [
                        'id' => $c->id,
                        'name' => $c->name,
                        'state' => $c->state,
                        'url' => url('/' . $c->slug),
                    ])->values(),
                    'categories' => $matchedCategories->take(3)->map(fn (Category $cat): array => [
                        'id' => $cat->id,
                        'name' => $cat->name,
                        'city' => $cat->city?->name,
                        'url' => url(($cat->city ? '/' . $cat->city->slug : '') . '/category/' . $cat->slug),
                    ])->values(),
                    'people' => $jsonPeople->map(function (Person $p): array {
                        $catNames = $p->categories->isNotEmpty()
                            ? $p->categories->pluck('name')->implode(', ')
                            : ($p->category->name ?? 'Icon');

                        return [
                            'id' => $p->id,
                            'name' => $p->name,
                            'profession' => $p->profession,
                            'category' => $catNames,
                            'city' => $p->city->name ?? null,
                            'image' => $p->portrait_image ?: $p->cover_image,
                            'url' => url('/person/' . ($p->slug ?: $p->id)),
                        ];
                    })->values(),
                ])->header('X-Robots-Tag', 'noindex, nofollow');
            }

            $people = $peopleQuery->paginate(12)->withQueryString();
        } elseif ($isJson) {
            return response()->json([
                'articles' => [],
                'total_people' => 0,
                'cities' => [],
                'categories' => [],
                'people' => [],
            ])->header('X-Robots-Tag', 'noindex, nofollow');
        } elseif ($selectedCity) {
            $people = Person::with(['category', 'categories', 'city', 'tags'])
                ->published()
                ->where('city_id', $selectedCity->id)
                ->orderBy('sort_order')
                ->latest()
                ->paginate(12)
                ->withQueryString();
        }

        $articles = collect();

        return view('pages.search', compact(
            'term',
            'selectedCity',
            'activeCities',
            'activeCategories',
            'matchedCities',
            'matchedCategories',
            'articles',
            'people'
        ));
    }
}
