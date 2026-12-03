<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\City;
use App\Models\Setting;

class BrandFrontendController extends Controller
{
    /**
     * Display city-scoped Featured Brand Partners.
     */
    public function cityBrands($citySlug)
    {
        $city = City::where('slug', strtolower($citySlug))->where('is_active', true)->firstOrFail();

        return $this->renderBrands($city);
    }

    /**
     * Display National Featured Brand Partners with mandatory commercial disclosures.
     */
    public function index()
    {
        return $this->renderBrands(null);
    }

    /**
     * Shared renderer for Featured Brand Partners.
     */
    protected function renderBrands(?City $city)
    {
        $brands = Brand::with('city')
            ->where('is_active', true)
            ->when($city, fn($q) => $q->where(function ($sub) use ($city) {
                $sub->where('city_id', $city->id)->orWhereNull('city_id');
            }))
            ->orderBy('sort_order')
            ->get();

        $disclosure = Setting::get('disclosure_text');

        return view('pages.featured-brands', compact('city', 'brands', 'disclosure'));
    }
}
