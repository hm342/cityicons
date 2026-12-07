<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\MagazineEdition;
use App\Models\City;
use Illuminate\Http\Request;

class MagazineFrontendController extends Controller
{
    /**
     * Display city-scoped Magazine showcase & archive.
     */
    public function cityMagazine($citySlug, Request $request)
    {
        $city = City::where('slug', strtolower($citySlug))->where('is_active', true)->firstOrFail();

        return $this->renderMagazine($city, $request);
    }

    /**
     * Display National All-India Magazine showcase & archive.
     */
    public function index(Request $request)
    {
        return $this->renderMagazine(null, $request);
    }

    /**
     * Shared renderer for Magazine showcase & archive.
     */
    protected function renderMagazine(?City $city, ?Request $request = null)
    {
        $categories = Category::forCity($city?->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $editions = MagazineEdition::with(['city', 'category'])
            ->where('is_active', true)
            ->when($city, fn ($q) => $q->where('city_id', $city->id))
            ->when($request?->filled('category'), function ($q) use ($request): void {
                $catSlug = strtolower((string) $request->category);
                $q->whereHas('category', fn ($cq) => $cq->where('slug', $catSlug));
            })
            ->orderBy('issue_number', 'desc')
            ->get();

        $currentIssue = $editions->first();
        $pastIssues = $editions->slice(1);

        return view('pages.magazine', compact('city', 'editions', 'currentIssue', 'pastIssues', 'categories'));
    }
}
