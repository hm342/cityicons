<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\AdBanner;
use App\Models\Article;
use App\Support\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdBannerController extends Controller
{
    use ScopesToAllowedCities;

    public function index()
    {
        $query = AdBanner::with(['city', 'article'])->latest();
        $this->applyCityReadScope($query);
        $banners = $query->get();

        return view('admin.ad-banners.index', compact('banners'));
    }

    public function create()
    {
        $cities = $this->accessibleCities(false);
        $articles = $this->articleOptions();

        return view('admin.ad-banners.create', compact('cities', 'articles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBanner($request);
        $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? null, $request->has('city_id'));
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['open_in_new_tab'] = $request->boolean('open_in_new_tab');
        $validated['placement'] = !empty($validated['placement']) ? $validated['placement'] : 'all';

        $adType = $validated['ad_type'] ?? 'advertise';
        $validated['ad_type'] = $adType;

        if ($adType === 'article' && !empty($validated['article_id'])) {
            $article = Article::findOrFail($validated['article_id']);
            $this->authorizeCityAccess($article->city_id ? (int) $article->city_id : null);
            if (empty($validated['brand_name'])) {
                $validated['brand_name'] = $article->title ?: 'Paid Editorial Story';
            }
            $validated['target_url'] = '/article/' . $article->id;
            $validated['cta_label'] = !empty($validated['cta_label']) ? $validated['cta_label'] : 'Read Story';
        } else {
            $validated['article_id'] = null;
            if (empty($validated['brand_name'])) {
                $validated['brand_name'] = 'Advertise With CityIcons';
            }
            $validated['target_url'] = !empty($validated['target_url'])
                ? (HtmlSanitizer::safeUrl($validated['target_url']) ?? '/advertise')
                : '/advertise';
            $validated['cta_label'] = !empty($validated['cta_label']) ? $validated['cta_label'] : 'Explore';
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
        $articles = $this->articleOptions();

        return view('admin.ad-banners.edit', compact('banner', 'cities', 'articles'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $banner = AdBanner::findOrFail($id);
        $this->authorizeCityAccess($banner->city_id ? (int) $banner->city_id : null);

        $validated = $this->validateBanner($request);
        $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? $banner->city_id, $request->has('city_id'));
        $validated['is_active'] = $request->boolean('is_active');
        $validated['open_in_new_tab'] = $request->boolean('open_in_new_tab');
        $validated['placement'] = !empty($validated['placement']) ? $validated['placement'] : ($banner->placement ?? 'all');

        $adType = $validated['ad_type'] ?? ($banner->ad_type ?? 'advertise');
        $validated['ad_type'] = $adType;

        if ($adType === 'article' && !empty($validated['article_id'])) {
            $article = Article::findOrFail($validated['article_id']);
            $this->authorizeCityAccess($article->city_id ? (int) $article->city_id : null);
            if (empty($validated['brand_name'])) {
                $validated['brand_name'] = $article->title ?: $banner->brand_name;
            }
            $validated['target_url'] = '/article/' . $article->id;
            $validated['cta_label'] = !empty($validated['cta_label']) ? $validated['cta_label'] : 'Read Story';
        } else {
            $validated['article_id'] = null;
            if (empty($validated['brand_name'])) {
                $validated['brand_name'] = $banner->brand_name ?: 'Advertise With CityIcons';
            }
            $validated['target_url'] = !empty($validated['target_url'])
                ? (HtmlSanitizer::safeUrl($validated['target_url']) ?? '/advertise')
                : '/advertise';
            $validated['cta_label'] = !empty($validated['cta_label']) ? $validated['cta_label'] : 'Explore';
        }

        $filesToDelete = [];
        $validated = array_merge($validated, $this->handleUploads($request, $banner, $filesToDelete));

        $banner->update($validated);

        \App\Support\UploadedFileCleaner::deleteStoredPath(...array_filter($filesToDelete));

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
        // AdBanner uses SoftDeletes: preserve uploaded media until permanent purge
        $banner->delete();

        return redirect()->route('admin.ad-banners.index')
            ->with('success', 'Advertisement banner removed.');
    }

    private function articleOptions()
    {
        $query = Article::query()->published()->latest();
        $this->applyCityReadScope($query);

        return $query->limit(100)->get(['id', 'title', 'excerpt', 'cover_image', 'status']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateBanner(Request $request): array
    {
        return $request->validate([
            'city_id' => ['nullable', 'exists:cities,id'],
            'ad_type' => ['nullable', 'in:article,advertise'],
            'article_id' => ['nullable', 'required_if:ad_type,article', 'exists:articles,id'],
            'brand_name' => ['nullable', 'required_if:ad_type,advertise', 'string', 'max:120'],
            'caption' => ['nullable', 'string', 'max:180'],
            'cta_label' => ['nullable', 'string', 'max:60'],
            'target_url' => ['nullable', 'string', 'max:500'],
            'placement' => ['nullable', 'in:' . implode(',', array_keys(AdBanner::PLACEMENTS))],
            'image_one_file' => ['nullable', 'image', 'max:4096'],
            'image_two_file' => ['nullable', 'image', 'max:4096'],
            'logo_image_file' => ['nullable', 'image', 'max:2048'],
        ]);
    }

    /**
     * @param  array<int, string|null>  $filesToDelete
     * @return array<string, string|null>
     */
    private function handleUploads(Request $request, ?AdBanner $existing = null, array &$filesToDelete = []): array
    {
        $paths = [];

        foreach (['image_one' => 'image_one_file', 'image_two' => 'image_two_file', 'logo_image' => 'logo_image_file'] as $col => $input) {
            if ($request->hasFile($input)) {
                if ($existing) {
                    $filesToDelete[] = $existing->{$col};
                }
                $paths[$col] = '/storage/' . $request->file($input)->store('ads', 'public');
            } elseif ($request->boolean('remove_' . $input)) {
                if ($existing) {
                    $filesToDelete[] = $existing->{$col};
                }
                $paths[$col] = null;
            } elseif ($existing) {
                $paths[$col] = $existing->{$col};
            }
        }

        return $paths;
    }
}
