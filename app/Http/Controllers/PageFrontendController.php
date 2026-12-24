<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\CustomPage;
use App\Support\EditorialLinks;

class PageFrontendController extends Controller
{
    public function about()
    {
        $custom = CustomPage::with(['category', 'city', 'sections'])
            ->where('slug', 'about')
            ->where('is_active', true)
            ->first();

        if ($custom) {
            return $this->renderPage($custom, null);
        }

        return view('pages.about', ['active' => 'about']);
    }

    public function contact(?string $citySlug = null)
    {
        if ($citySlug !== null) {
            $city = City::where('slug', strtolower($citySlug))
                ->where('is_active', true)
                ->firstOrFail();

            return view('pages.contact', ['city' => $city, 'active' => 'contact']);
        }

        $custom = CustomPage::with(['category', 'city', 'sections'])
            ->where('slug', 'contact')
            ->where('is_active', true)
            ->first();

        if ($custom) {
            return $this->renderPage($custom, null);
        }

        return view('pages.contact', ['active' => 'contact']);
    }

    public function policy(string $slug = 'editorial')
    {
        $cleanSlug = strtolower($slug);
        $custom = CustomPage::with(['category', 'city', 'sections'])
            ->where('slug', 'policies-' . $cleanSlug)
            ->where('is_active', true)
            ->first();

        if ($custom) {
            return $this->renderPage($custom, null);
        }

        if (!array_key_exists($cleanSlug, EditorialLinks::policies())) {
            abort(404);
        }

        return view('pages.policy', ['slug' => $cleanSlug]);
    }

    public function cityPolicy(string $citySlug, string $slug = 'editorial')
    {
        $city = City::where('slug', strtolower($citySlug))
            ->where('is_active', true)
            ->firstOrFail();

        $cleanSlug = strtolower($slug);
        if (!array_key_exists($cleanSlug, EditorialLinks::policies())) {
            abort(404);
        }

        return view('pages.policy', ['city' => $city, 'slug' => $cleanSlug]);
    }

    /**
     * Render a National custom page (/p/{slug} or /page/{slug}).
     */
    public function show(string $slug)
    {
        $page = CustomPage::with(['category', 'city', 'sections.category', 'sections.city', 'sections.article'])
            ->where('slug', strtolower($slug))
            ->where('is_active', true)
            ->firstOrFail();

        if ($page->scope === 'city' && $page->city_id) {
            abort(404);
        }

        return $this->renderPage($page, null);
    }

    /**
     * Render a City-scoped custom page (/{city}/p/{slug}).
     */
    public function cityShow(string $citySlug, string $slug)
    {
        $city = City::where('slug', strtolower($citySlug))
            ->where('is_active', true)
            ->firstOrFail();

        $page = CustomPage::with(['category', 'city', 'sections.category', 'sections.city', 'sections.article'])
            ->where('slug', strtolower($slug))
            ->where('is_active', true)
            ->firstOrFail();

        if ($page->scope === 'national' || ($page->city_id && (int) $page->city_id !== (int) $city->id)) {
            abort(404);
        }

        return $this->renderPage($page, $city);
    }

    /**
     * Shared renderer for dynamic custom pages (supports page-level feed + stacked dynamic PageSections).
     */
    public function renderPage(CustomPage $page, ?City $city = null)
    {
        $data = $page->fetchItems($city);
        $activeCities = $city ? collect([$city]) : City::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $sections = $page->sections()
            ->with(['category', 'city', 'article'])
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->reject(fn ($sec): bool => ($sec->section_type ?? '') === 'articles_grid')
            ->map(function ($sec) use ($city, $activeCities): array {
                if ($city && !$sec->city_id) {
                    $sec->city_id = $city->id;
                }

                return [
                    'section' => $sec,
                    'data' => $sec->resolveData(['cities' => $activeCities]),
                ];
            })
            ->values();

        return view('pages.custom-page', [
            'page' => $page,
            'city' => $city,
            'articles' => $data['articles'],
            'people' => $data['people'],
            'pageSections' => $sections,
        ]);
    }
}
