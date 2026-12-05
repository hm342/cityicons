<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\CustomPage;

class PageFrontendController extends Controller
{
    /**
     * Render a National custom page (/p/{slug}).
     */
    public function show(string $slug)
    {
        $page = CustomPage::with(['category', 'city'])
            ->where('slug', strtolower($slug))
            ->where('is_active', true)
            ->firstOrFail();

        if ($page->scope === 'city' && $page->city_id) {
            abort(404);
        }

        $data = $page->fetchItems(null);

        return view('pages.custom-page', [
            'page' => $page,
            'city' => null,
            'articles' => $data['articles'],
            'people' => $data['people'],
        ]);
    }

    /**
     * Render a City-scoped custom page (/{city}/p/{slug}).
     */
    public function cityShow(string $citySlug, string $slug)
    {
        $city = City::where('slug', strtolower($citySlug))
            ->where('is_active', true)
            ->firstOrFail();

        $page = CustomPage::with(['category', 'city'])
            ->where('slug', strtolower($slug))
            ->where('is_active', true)
            ->firstOrFail();

        if ($page->city_id && (int) $page->city_id !== (int) $city->id) {
            abort(404);
        }

        $data = $page->fetchItems($city);

        return view('pages.custom-page', [
            'page' => $page,
            'city' => $city,
            'articles' => $data['articles'],
            'people' => $data['people'],
        ]);
    }
}
