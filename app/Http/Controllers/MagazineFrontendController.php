<?php

namespace App\Http\Controllers;

use App\Models\MagazineEdition;
use App\Models\City;

class MagazineFrontendController extends Controller
{
    /**
     * Display city-scoped Magazine showcase & archive.
     */
    public function cityMagazine($citySlug)
    {
        $city = City::where('slug', strtolower($citySlug))->where('is_active', true)->firstOrFail();

        return $this->renderMagazine($city);
    }

    /**
     * Display National All-India Magazine showcase & archive.
     */
    public function index()
    {
        return $this->renderMagazine(null);
    }

    /**
     * Shared renderer for Magazine showcase & archive.
     */
    protected function renderMagazine(?City $city)
    {
        $editions = MagazineEdition::with('city')
            ->where('is_active', true)
            ->when($city, fn($q) => $q->where('city_id', $city->id))
            ->orderBy('issue_number', 'desc')
            ->get();

        $currentIssue = $editions->first();
        $pastIssues = $editions->slice(1);

        return view('pages.magazine', compact('city', 'editions', 'currentIssue', 'pastIssues'));
    }
}
