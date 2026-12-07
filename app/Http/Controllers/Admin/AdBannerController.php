<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\AdBanner;
use App\Support\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdBannerController extends Controller
{
    use ScopesToAllowedCities;

    public function index()
    {
        $query = AdBanner::with('city')->latest();
        $this->applyCityReadScope($query);
        $banners = $query->get();

        return view('admin.ad-banners.index', compact('banners'));
    }

    public function create()
    {
        $cities = $this->accessibleCities(false);

        return view('admin.ad-banners.create', compact('cities'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBanner($request);
        $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? null, $request->has('city_id'));
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['open_in_new_tab'] = $request->boolean('open_in_new_tab');
        $validated['cta_label'] = !empty($validated['cta_label']) ? $validated['cta_label'] : 'Explore';

        if (!empty($validated['target_url'])) {
            $validated['target_url'] = HtmlSanitizer::safeUrl($validated['target_url']) ?? '/advertise';
        }

        $validated = array_merge($validated, $this->handleUploads($request));

        AdBanner::create($validated);

        return redirect()->route('admin.ad-banners.index')
            ->with('success', 'Advertisement banner created.');
    }

    public function edit(int $id)
    {
        $banner = AdBanner::findOrFail($id);
        $this->authorizeCityAccess($banner->city_id ? (int) $banner->city_id : null);
        $cities = $this->accessibleCities(false);

        return view('admin.ad-banners.edit', compact('banner', 'cities'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $banner = AdBanner::findOrFail($id);
        $this->authorizeCityAccess($banner->city_id ? (int) $banner->city_id : null);

        $validated = $this->validateBanner($request);
        $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? $banner->city_id, $request->has('city_id'));
        $validated['is_active'] = $request->boolean('is_active');
        $validated['open_in_new_tab'] = $request->boolean('open_in_new_tab');
        $validated['cta_label'] = !empty($validated['cta_label']) ? $validated['cta_label'] : 'Explore';

        if (!empty($validated['target_url'])) {
            $validated['target_url'] = HtmlSanitizer::safeUrl($validated['target_url']) ?? '/advertise';
        }

        $uploads = $this->handleUploads($request, $banner);
        $validated = array_merge($validated, $uploads);

        $banner->update($validated);

        return redirect()->route('admin.ad-banners.index')
            ->with('success', 'Advertisement banner updated.');
    }

    public function toggle(int $id): RedirectResponse
    {
        $banner = AdBanner::findOrFail($id);
        $this->authorizeCityAccess($banner->city_id ? (int) $banner->city_id : null);
        $banner->update(['is_active' => !$banner->is_active]);

        return redirect()->route('admin.ad-banners.index')
            ->with('success', $banner->is_active ? 'Ad banner activated.' : 'Ad banner paused.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $banner = AdBanner::findOrFail($id);
        $this->authorizeCityAccess($banner->city_id ? (int) $banner->city_id : null);
        $banner->delete();

        return redirect()->route('admin.ad-banners.index')
            ->with('success', 'Advertisement banner removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateBanner(Request $request): array
    {
        return $request->validate([
            'city_id' => ['nullable', 'exists:cities,id'],
            'brand_name' => ['required', 'string', 'max:120'],
            'caption' => ['nullable', 'string', 'max:180'],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'target_url' => ['nullable', 'string', 'max:500'],
            'placement' => ['required', 'in:' . implode(',', array_keys(AdBanner::PLACEMENTS))],
            'image_one_file' => ['nullable', 'image', 'max:4096'],
            'image_two_file' => ['nullable', 'image', 'max:4096'],
            'logo_image_file' => ['nullable', 'image', 'max:2048'],
        ]);
    }

    /**
     * @return array<string, string|null>
     */
    private function handleUploads(Request $request, ?AdBanner $existing = null): array
    {
        $paths = [];

        foreach (['image_one' => 'image_one_file', 'image_two' => 'image_two_file', 'logo_image' => 'logo_image_file'] as $col => $input) {
            if ($request->hasFile($input)) {
                $paths[$col] = '/storage/' . $request->file($input)->store('ads', 'public');
            } elseif ($request->boolean('remove_' . $input)) {
                $paths[$col] = null;
            } elseif ($existing) {
                $paths[$col] = $existing->{$col};
            }
        }

        return $paths;
    }
}
