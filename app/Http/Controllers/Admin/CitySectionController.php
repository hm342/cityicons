<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\City;
use App\Support\PageSections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CitySectionController extends Controller
{
    use ScopesToAllowedCities;

    public function index(Request $request)
    {
        $cities = $this->accessibleCities(false);
        $selectedCityId = $request->query('city_id')
            ? (int) $request->query('city_id')
            : ($this->effectiveAdminCityId() ?: $cities->first()?->id);

        if ($selectedCityId) {
            $this->authorizeCityAccess($selectedCityId);
        }

        $city = $selectedCityId ? City::find($selectedCityId) : null;
        $sections = $city ? PageSections::resolveCitySections($city) : [];

        return view('admin.city-sections.index', compact('cities', 'city', 'sections'));
    }

    public function update(Request $request, int $cityId): RedirectResponse
    {
        $this->authorizeCityAccess($cityId);
        $city = City::findOrFail($cityId);

        $validated = $request->validate([
            'sections' => ['required', 'array'],
            'sections.*.nav_label' => ['required', 'string', 'max:80'],
            'sections.*.title' => ['required', 'string', 'max:255'],
            'sections.*.subtitle' => ['nullable', 'string', 'max:500'],
            'sections.*.order' => ['required', 'integer', 'min:1', 'max:50'],
            'sections.*.enabled' => ['nullable', 'boolean'],
            'sections.*.show_in_nav' => ['nullable', 'boolean'],
        ]);

        $defaults = PageSections::cityDefaults($city->name);
        $payload = [];

        foreach ($defaults as $key => $def) {
            $submitted = $validated['sections'][$key] ?? [];
            $payload[$key] = [
                'nav_label' => $submitted['nav_label'] ?? $def['nav_label'],
                'title' => $submitted['title'] ?? $def['title'],
                'subtitle' => $submitted['subtitle'] ?? $def['subtitle'],
                'order' => (int) ($submitted['order'] ?? $def['order']),
                'enabled' => !empty($submitted['enabled']),
                'show_in_nav' => !empty($submitted['show_in_nav']),
            ];
        }

        $city->update(['page_sections' => $payload]);

        Cache::forget('active_cities_nav');
        Cache::forget('nav_box_cities');

        return redirect()->route('admin.city-sections.index', ['city_id' => $city->id])
            ->with('success', "{$city->name} page sections & section navigation updated cleanly.");
    }
}
