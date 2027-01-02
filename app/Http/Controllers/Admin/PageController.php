<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use App\Models\CustomPage;
use App\Models\NavigationItem;
use App\Models\PageSection;
use App\Support\HtmlSanitizer;
use App\Support\ManagesPageSections;
use App\Support\SlugGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    use ScopesToAllowedCities, ManagesPageSections;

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
            'layout' => ['nullable', Rule::in(array_keys(PageSection::LAYOUT_OPTIONS))],
            'sort_by' => ['nullable', Rule::in(array_keys(PageSection::SORT_OPTIONS))],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'hero_image_file' => ['nullable', 'image', 'max:5120'],
            'body' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        if (!$user->hasAllCitiesAccess()) {
            $validated['scope'] = 'city';
            $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? null);
            $validated['target_city_ids'] = [$validated['city_id']];
            if (!empty($validated['category_id'])) {
                $catCityId = Category::whereKey($validated['category_id'])->value('city_id');
                if ($catCityId && !in_array((int) $catCityId, $this->allowedCityIds() ?? [], true)) {
                    abort(403, 'You cannot bind a category from another city edition.');
                }
            }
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
        $validated['body'] = isset($validated['body']) ? HtmlSanitizer::clean($validated['body'], true) : null;
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['items_limit'] = $validated['items_limit'] ?? 12;

        if ($request->hasFile('hero_image_file')) {
            $path = $request->file('hero_image_file')->store('pages', 'public');
            $validated['hero_image'] = '/storage/' . $path;
        }

        unset($validated['hero_image_file']);

        $page = \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $user, $request): CustomPage {
            $created = CustomPage::create($validated);

            // Optional direct menu binding
            if ($user->hasAllCitiesAccess()) {
                if ($request->boolean('add_to_main_nav')) {
                    NavigationItem::create([
                        'label' => $created->title,
                        'group' => 'main',
                        'type' => 'custom_page',
                        'target' => $created->slug,
                        'page_id' => $created->id,
                        'scope' => $created->scope,
                        'sort_order' => ((int) NavigationItem::where('group', 'main')->max('sort_order')) + 1,
                        'is_active' => true,
                        'open_in_new_tab' => false,
                    ]);
                }
                if ($request->boolean('add_to_footer')) {
                    NavigationItem::create([
                        'label' => $created->title,
                        'group' => 'footer_explore',
                        'type' => 'custom_page',
                        'target' => $created->slug,
                        'page_id' => $created->id,
                        'scope' => $created->scope,
                        'sort_order' => ((int) NavigationItem::where('group', 'footer_explore')->max('sort_order')) + 1,
                        'is_active' => true,
                        'open_in_new_tab' => false,
                    ]);
                }
            }

            return $created;
        });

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
        $sections = $page->sections()->with(['category', 'city', 'article'])->get();
        $articles = Article::published()->latest()->take(60)->get(['id', 'title', 'city_id']);

        return view('admin.pages.edit', compact('page', 'cities', 'categories', 'selectedCityId', 'sections', 'articles'));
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
            'layout' => ['nullable', Rule::in(array_keys(PageSection::LAYOUT_OPTIONS))],
            'sort_by' => ['nullable', Rule::in(array_keys(PageSection::SORT_OPTIONS))],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'hero_image_file' => ['nullable', 'image', 'max:5120'],
            'body' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        if (!$user->hasAllCitiesAccess()) {
            $validated['scope'] = 'city';
            $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? $page->city_id);
            $validated['target_city_ids'] = [$validated['city_id']];
            if (!empty($validated['category_id'])) {
                $catCityId = Category::whereKey($validated['category_id'])->value('city_id');
                if ($catCityId && !in_array((int) $catCityId, $this->allowedCityIds() ?? [], true)) {
                    abort(403, 'You cannot bind a category from another city edition.');
                }
            }
        } else {
            $selectedCityIds = array_values(array_unique(array_map('intval', $request->input('target_city_ids', []))));
            $validated['target_city_ids'] = empty($selectedCityIds) ? null : $selectedCityIds;
        }

        $validated['slug'] = SlugGenerator::unique(
            CustomPage::class,
            !empty($validated['slug']) ? $validated['slug'] : $validated['title'],
            $page->id
        );
        $validated['body'] = isset($validated['body']) ? HtmlSanitizer::clean($validated['body'], true) : null;
        $validated['is_active'] = $request->boolean('is_active');
        $validated['items_limit'] = $validated['items_limit'] ?? 12;

        $oldHero = null;
        if ($request->hasFile('hero_image_file')) {
            $oldHero = $page->hero_image;
            $path = $request->file('hero_image_file')->store('pages', 'public');
            $validated['hero_image'] = '/storage/' . $path;
        } elseif ($request->boolean('remove_hero_image_file')) {
            $oldHero = $page->hero_image;
            $validated['hero_image'] = null;
        }

        unset($validated['hero_image_file']);

        \Illuminate\Support\Facades\DB::transaction(function () use ($page, $validated): void {
            $page->update($validated);
            NavigationItem::where('page_id', $page->id)->update(['target' => $page->slug, 'scope' => $page->scope]);
        });

        \App\Support\UploadedFileCleaner::deleteStoredPath($oldHero);
        Cache::forget('site_navigation');

        return redirect()->route('admin.pages.edit', $page->id)->with('success', "Custom page \"{$page->title}\" updated.");
    }

    public function storeSection(Request $request, int $id): RedirectResponse
    {
        $page = CustomPage::findOrFail($id);
        if (!Auth::user()->hasAllCitiesAccess()) {
            $this->authorizeCityAccess($page->city_id ? (int) $page->city_id : null);
        }

        $data = $this->validateSectionPayload($request);
        $data['page_id'] = $page->id;
        $data['sort_order'] = $data['sort_order']
            ?? ((int) $page->sections()->max('sort_order') + 1);

        PageSection::create($data);

        return redirect()->route('admin.pages.edit', $page->id)->with('success', 'Page section added.');
    }

    public function updateSection(Request $request, int $id, int $sectionId): RedirectResponse
    {
        $page = CustomPage::findOrFail($id);
        if (!Auth::user()->hasAllCitiesAccess()) {
            $this->authorizeCityAccess($page->city_id ? (int) $page->city_id : null);
        }

        $section = $page->sections()->findOrFail($sectionId);
        $data = $this->validateSectionPayload($request, $section);
        $data['sort_order'] = $data['sort_order'] ?? $section->sort_order;
        $section->update($data);

        return redirect()->route('admin.pages.edit', $page->id)->with('success', 'Page section updated.');
    }

    public function toggleSection(int $id, int $sectionId): RedirectResponse
    {
        $page = CustomPage::findOrFail($id);
        if (!Auth::user()->hasAllCitiesAccess()) {
            $this->authorizeCityAccess($page->city_id ? (int) $page->city_id : null);
        }

        $section = $page->sections()->findOrFail($sectionId);
        $section->update(['is_active' => !$section->is_active]);

        return redirect()->route('admin.pages.edit', $page->id)->with('success', 'Section visibility updated.');
    }

    public function moveSection(Request $request, int $id, int $sectionId): RedirectResponse
    {
        $page = CustomPage::findOrFail($id);
        if (!Auth::user()->hasAllCitiesAccess()) {
            $this->authorizeCityAccess($page->city_id ? (int) $page->city_id : null);
        }

        $section = $page->sections()->findOrFail($sectionId);
        $direction = $request->input('direction', 'down') === 'up' ? 'up' : 'down';
        $this->reorderSection($section, $direction);

        return redirect()->route('admin.pages.edit', $page->id)->with('success', 'Section order updated.');
    }

    public function destroySection(int $id, int $sectionId): RedirectResponse
    {
        $page = CustomPage::findOrFail($id);
        if (!Auth::user()->hasAllCitiesAccess()) {
            $this->authorizeCityAccess($page->city_id ? (int) $page->city_id : null);
        }

        $section = $page->sections()->findOrFail($sectionId);
        \App\Support\UploadedFileCleaner::deleteStoredPath($section->image_path);
        $section->delete();

        return redirect()->route('admin.pages.edit', $page->id)->with('success', 'Page section deleted.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $page = CustomPage::findOrFail($id);
        if (!Auth::user()->hasAllCitiesAccess()) {
            $this->authorizeCityAccess($page->city_id ? (int) $page->city_id : null);
        }

        $sectionImages = $page->sections()->pluck('image_path')->filter()->all();
        \App\Support\UploadedFileCleaner::deleteStoredPath($page->hero_image, ...$sectionImages);
        $page->delete();
        Cache::forget('site_navigation');

        return redirect()->route('admin.pages.index')->with('success', 'Custom page deleted.');
    }
}
