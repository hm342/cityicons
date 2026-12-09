<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Person;
use Illuminate\Http\Request;

class SearchFrontendController extends Controller
{
    /**
     * Search across editorial stories and documented people.
     * Fully parameterized to guarantee protection against SQL injection.
     */
    public function search(Request $request)
    {
        $term = trim($request->input('q', ''));

        $articles = collect();
        $people = collect();

        if ($term !== '') {
            $escapedTerm = addcslashes($term, '\\%_');

            $articles = Article::with(['category', 'city'])
                ->published()
                ->where(function ($q) use ($escapedTerm) {
                    $q->where('title', 'like', "%{$escapedTerm}%")
                      ->orWhere('excerpt', 'like', "%{$escapedTerm}%")
                      ->orWhere('author_name', 'like', "%{$escapedTerm}%");
                })
                ->latest()
                ->take(12)
                ->get();

            $people = Person::with(['category', 'city'])
                ->published()
                ->where(function ($q) use ($escapedTerm) {
                    $q->where('name', 'like', "%{$escapedTerm}%")
                      ->orWhere('profession', 'like', "%{$escapedTerm}%")
                      ->orWhere('tagline', 'like', "%{$escapedTerm}%")
                      ->orWhere('organization', 'like', "%{$escapedTerm}%");
                })
                ->latest()
                ->take(12)
                ->get();
        }

        // Live JSON response for search modal
        if ($request->wantsJson() || $request->has('json')) {
            return response()->json([
                'articles' => $articles->map(fn($a) => [
                    'id' => $a->id,
                    'title' => $a->title,
                    'category' => $a->category->name ?? 'Story',
                    'city' => $a->city->name ?? null,
                    'image' => $a->cover_image,
                    'url' => $a->publicUrl(),
                ]),
                'people' => $people->map(fn($p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'profession' => $p->profession,
                    'category' => $p->category->name ?? strtoupper($p->type),
                    'city' => $p->city->name ?? null,
                    'image' => $p->portrait_image ?: $p->cover_image,
                    'url' => url('/person/' . ($p->slug ?: $p->id)),
                ]),
            ])->header('X-Robots-Tag', 'noindex, nofollow');
        }

        return view('pages.search', compact('term', 'articles', 'people'));
    }
}
