<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CustomPage;
use App\Models\NavigationItem;
use App\Support\HtmlSanitizer;
use App\Support\SlugGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    use ScopesToAllowedCities;

    public function index()
    {
        $query = CustomPage::with(['city', 'category'])->latest();
        $allowed = $this->allowedCityIds();
        $activeCityId = $this->effectiveAdminCityId();

        if ($allowed !== null) {
            $query->whereIn('city_id', empty($allowed) ? [0] : $allowed);
            if ($activeCityId && in_array($activeCityId, $allowed, true)) {
                $query->where('city_id', $activeCityId);
            }
        } elseif ($activeCityId) {
            $query->where(function ($q) use ($activeCityId): void {
                $q->where('city_id', $activeCityId)->orWhere('scope', 'all');
            });
        }

        $pages = $query->paginate(20)->withQueryString();

        return view('admin.pages.index', compact('pages', 'activeCityId'));
    }

    public function create()
    {
        $selectedCityId = $this->effectiveAdminCityId();
        $cities = $this->accessibleCities(false);
        $categories = Category::forCity($selectedCityId)->orderBy('name')->get();

        return view('admin.pages.create', compact('cities', 'categories', 'selectedCityId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:180', 'unique:custom_pages,slug'],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'scope' => ['required', Rule::in(array_keys(CustomPage::SCOPES))],
            'city_id' => ['nullable', 'exists:cities,id'],
            'content_type' => ['required', Rule::in(array_keys(CustomPage::CONTENT_TYPES))],
            'category_id' => ['nullable', 'exists:categories,id'],
            'target_city_ids' => ['nullable', 'array'],
            'target_city_ids.*' => ['integer', 'exists:cities,id'],
            'person_type' => ['nullable', Rule::in(['all', 'icon', 'rising', 'voice'])],
            'items_limit' => ['nullable', 'integer', 'min:1', 'max:48'],
            'hero_image_file' => ['nullable', 'image', 'max:5120'],
            'body' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        if (!$user->hasAllCitiesAccess()) {
            $validated['scope'] = 'city';
            $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? null);
            $validated['target_city_ids'] = [$validated['city_id']];
        } elseif ($validated['scope'] === 'city') {
            $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? null);
        } elseif ($this->effectiveAdminCityId() && !empty($validated['city_id'])) {
            $validated['city_id'] = (int) $validated['city_id'];
        } else {
            $validated['city_id'] = $validated['scope'] === 'national' ? null : ($validated['city_id'] ?? null);
        }

        $validated['slug'] = SlugGenerator::unique(
            CustomPage::class,
            !empty($validated['slug']) ? $validated['slug'] : $validated['title']
        );
        $validated['body'] = isset($validated['body']) ? HtmlSanitizer::clean($validated['body']) : null;
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['items_limit'] = $validated['items_limit'] ?? 12;

        if ($request->hasFile('hero_image_file')) {
            $path = $request->file('hero_image_file')->store('pages', 'public');
            $validated['hero_image'] = '/storage/' . $path;
        }

        unset($validated['hero_image_file']);

        $page = CustomPage::create($validated);

        // Optional direct menu binding
        if ($user->hasAllCitiesAccess()) {
            if ($request->boolean('add_to_main_nav')) {
                NavigationItem::create([
                    'label' => $page->title,
                    'group' => 'main',
                    'type' => 'custom_page',
                    'target' => $page->slug,
                    'page_id' => $page->id,
                    'scope' => $page->scope,
                    'sort_order' => ((int) NavigationItem::where('group', 'main')->max('sort_order')) + 1,
                    'is_active' => true,
                    'open_in_new_tab' => false,
                ]);
            }
            if ($request->boolean('add_to_footer')) {
                NavigationItem::create([
                    'label' => $page->title,
                    'group' => 'footer_explore',
                    'type' => 'custom_page',
                    'target' => $page->slug,
                    'page_id' => $page->id,
                    'scope' => $page->scope,
                    'sort_order' => ((int) NavigationItem::where('group', 'footer_explore')->max('sort_order')) + 1,
                    'is_active' => true,
                    'open_in_new_tab' => false,
                ]);
            }
        }

        Cache::forget('site_navigation');

        return redirect()->route('admin.pages.index')->with('success', "Custom page \"{$page->title}\" created successfully.");
    }

    public function edit(int $id)
    {
        $page = CustomPage::findOrFail($id);
        if (!Auth::user()->hasAllCitiesAccess()) {
            $this->authorizeCityAccess($page->city_id ? (int) $page->city_id : null);
        }

        $selectedCityId = $page->city_id ?: $this->effectiveAdminCityId();
        $cities = $this->accessibleCities(false);
        $categories = Category::forCity($selectedCityId)->orderBy('name')->get();

        return view('admin.pages.edit', compact('page', 'cities', 'categories', 'selectedCityId'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $page = CustomPage::findOrFail($id);
        $user = Auth::user();
        if (!$user->hasAllCitiesAccess()) {
            $this->authorizeCityAccess($page->city_id ? (int) $page->city_id : null);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('custom_pages', 'slug')->ignore($page->id)],
            'subtitle' => ['nullable', 'string', 'max:500'],
            'scope' => ['required', Rule::in(array_keys(CustomPage::SCOPES))],
            'city_id' => ['nullable', 'exists:cities,id'],
            'content_type' => ['required', Rule::in(array_keys(CustomPage::CONTENT_TYPES))],
            'category_id' => ['nullable', 'exists:categories,id'],
            'target_city_ids' => ['nullable', 'array'],
            'target_city_ids.*' => ['integer', 'exists:cities,id'],
            'person_type' => ['nullable', Rule::in(['all', 'icon', 'rising', 'voice'])],
            'items_limit' => ['nullable', 'integer', 'min:1', 'max:48'],
            'hero_image_file' => ['nullable', 'image', 'max:5120'],
            'body' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        if (!$user->hasAllCitiesAccess()) {
            $validated['scope'] = 'city';
            $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? $page->city_id);
            $validated['target_city_ids'] = [$validated['city_id']];
        }

        $validated['slug'] = SlugGenerator::unique(
            CustomPage::class,
            !empty($validated['slug']) ? $validated['slug'] : $validated['title'],
            $page->id
        );
        $validated['body'] = isset($validated['body']) ? HtmlSanitizer::clean($validated['body']) : null;
        $validated['is_active'] = $request->boolean('is_active');
        $validated['items_limit'] = $validated['items_limit'] ?? 12;

        if ($request->hasFile('hero_image_file')) {
            $path = $request->file('hero_image_file')->store('pages', 'public');
            $validated['hero_image'] = '/storage/' . $path;
        } elseif ($request->boolean('remove_hero_image_file')) {
            $validated['hero_image'] = null;
        }

        unset($validated['hero_image_file']);

        $page->update($validated);

        NavigationItem::where('page_id', $page->id)->update(['target' => $page->slug, 'scope' => $page->scope]);
        Cache::forget('site_navigation');

        return redirect()->route('admin.pages.index')->with('success', "Custom page \"{$page->title}\" updated.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $page = CustomPage::findOrFail($id);
        if (!Auth::user()->hasAllCitiesAccess()) {
            $this->authorizeCityAccess($page->city_id ? (int) $page->city_id : null);
        }

        $page->delete();
        Cache::forget('site_navigation');

        return redirect()->route('admin.pages.index')->with('success', 'Custom page deleted.');
    }
}
