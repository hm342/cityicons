<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\City;
use App\Models\CustomPage;
use App\Models\NavigationItem;
use App\Models\Setting;
use App\Services\AdminAuditLogger;
use App\Support\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class NavigationController extends Controller
{
    /**
     * Require All-Cities / National access before managing global navigation & Cities Box.
     */
    private function ensureNationalAccess(): void
    {
        $user = Auth::user();
        if (!$user || !$user->hasAllCitiesAccess()) {
            abort(403, 'National navigation and the All-Cities selector can only be managed by unrestricted admins. Use City Page Sections to manage your assigned city navigation.');
        }
    }

    /**
     * Display the admin navigation & Cities Box manager.
     */
    public function index()
    {
        $this->ensureNationalAccess();

        $itemsByGroup = NavigationItem::with(['category', 'page'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('group');

        $categories = Category::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $customPages = CustomPage::where('is_active', true)->orderBy('title')->get();
        $cities = City::orderBy('sort_order')->orderBy('name')->get();
        $settings = Setting::all()->pluck('value', 'key');

        $routePresets = [
            '/' => 'All-India Home',
            'icons' => 'Icons Directory',
            'the-list' => 'The List',
            'magazine' => 'Magazine Archive',
            'featured-brands' => 'Featured Brands',
            'about' => 'About (National Only)',
            'contact' => 'Contact',
            'nominate' => 'Nominate',
            'search' => 'Search Archive',
            '#sec-hero' => 'City Section: City Overview',
            '#sec-manifesto' => 'City Section: Manifesto',
            '#sec-featured-icons' => 'City Section: Icons Directory',
            '#sec-the-list' => 'City Section: The List',
            '#sec-magazine' => 'City Section: Magazine',
            'policies/editorial' => 'Policy: Editorial Policy',
            'policies/selection' => 'Policy: Selection Policy',
            'policies/fact-checking' => 'Policy: Fact-Checking Policy',
            'policies/political' => 'Policy: Political Policy',
            'policies/corrections' => 'Policy: Corrections Policy',
            'policies/paid-content' => 'Policy: Paid Content Disclosure',
            'policies/privacy' => 'Policy: Privacy & Content Rights',
            'policies/terms' => 'Policy: Terms of Use',
        ];

        return view('admin.navigation.index', compact(
            'itemsByGroup',
            'categories',
            'customPages',
            'cities',
            'settings',
            'routePresets'
        ));
    }

    /**
     * Store a new navigation link in any drawer or footer group.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->ensureNationalAccess();

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'group' => ['required', Rule::in(array_keys(NavigationItem::GROUPS))],
            'type' => ['required', Rule::in(array_keys(NavigationItem::TYPES))],
            'target' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'page_id' => ['nullable', 'exists:custom_pages,id'],
            'scope' => ['required', Rule::in(array_keys(NavigationItem::SCOPES))],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'open_in_new_tab' => ['boolean'],
        ]);

        if ($validated['type'] === 'category' && !empty($validated['category_id'])) {
            $category = Category::find($validated['category_id']);
            if ($category) {
                $validated['target'] = $category->slug;
                if (trim($validated['label']) === '') {
                    $validated['label'] = $category->name;
                }
            }
            $validated['page_id'] = null;
        } elseif ($validated['type'] === 'custom_page' && !empty($validated['page_id'])) {
            $page = CustomPage::find($validated['page_id']);
            if ($page) {
                $validated['target'] = $page->slug;
                if (trim($validated['label']) === '') {
                    $validated['label'] = $page->title;
                }
            }
            $validated['category_id'] = null;
        } elseif ($validated['type'] === 'url') {
            $safeUrl = HtmlSanitizer::safeUrl($validated['target'] ?? null);
            if ($safeUrl === null) {
                return back()->withErrors(['target' => 'Please enter a valid http(s), mailto, or relative URL.'])->withInput();
            }
            $validated['target'] = $safeUrl;
            $validated['category_id'] = null;
            $validated['page_id'] = null;
        }

        $validated['sort_order'] = $validated['sort_order']
            ?? ((int) NavigationItem::where('group', $validated['group'])->max('sort_order') + 1);
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['open_in_new_tab'] = $request->boolean('open_in_new_tab', false);

        $navItem = NavigationItem::create($validated);
        $this->clearCache();
        AdminAuditLogger::record('navigation.item_created', 'navigation_item', $navItem->id, null, [
            'label' => $navItem->label,
            'group' => $navItem->group,
        ]);

        return back()->with('success', 'Navigation item added.');
    }

    /**
     * Update an existing navigation item.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $this->ensureNationalAccess();
        $item = NavigationItem::findOrFail($id);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'group' => ['required', Rule::in(array_keys(NavigationItem::GROUPS))],
            'type' => ['required', Rule::in(array_keys(NavigationItem::TYPES))],
            'target' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'page_id' => ['nullable', 'exists:custom_pages,id'],
            'scope' => ['required', Rule::in(array_keys(NavigationItem::SCOPES))],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'open_in_new_tab' => ['boolean'],
        ]);

        if ($validated['type'] === 'category' && !empty($validated['category_id'])) {
            $category = Category::find($validated['category_id']);
            if ($category) {
                $validated['target'] = $category->slug;
            }
            $validated['page_id'] = null;
        } elseif ($validated['type'] === 'custom_page' && !empty($validated['page_id'])) {
            $page = CustomPage::find($validated['page_id']);
            if ($page) {
                $validated['target'] = $page->slug;
            }
            $validated['category_id'] = null;
        } else {
            $validated['category_id'] = null;
            $validated['page_id'] = null;
            if ($validated['type'] === 'url') {
                $safeUrl = HtmlSanitizer::safeUrl($validated['target'] ?? null);
                if ($safeUrl === null) {
                    return back()->withErrors(['target' => 'Please enter a valid http(s), mailto, or relative URL.'])->withInput();
                }
                $validated['target'] = $safeUrl;
            }
        }

        $validated['is_active'] = $request->boolean('is_active');
        $validated['open_in_new_tab'] = $request->boolean('open_in_new_tab');
        $validated['sort_order'] = $validated['sort_order'] ?? $item->sort_order;

        $item->update($validated);
        $this->clearCache();

        return back()->with('success', 'Navigation item updated.');
    }

    /**
     * Toggle active state for a navigation item.
     */
    public function toggle(int $id): RedirectResponse
    {
        $this->ensureNationalAccess();
        $item = NavigationItem::findOrFail($id);
        $item->update(['is_active' => !$item->is_active]);
        $this->clearCache();

        return back()->with('success', 'Navigation visibility updated.');
    }

    /**
     * Move a navigation item up or down within its group.
     */
    public function move(Request $request, int $id): RedirectResponse
    {
        $this->ensureNationalAccess();
        $validated = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ]);

        $item = NavigationItem::findOrFail($id);
        \Illuminate\Support\Facades\DB::transaction(function () use ($item, $validated): void {
            $siblings = NavigationItem::where('group', $item->group)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->values();

            $index = $siblings->search(fn (NavigationItem $s): bool => $s->id === $item->id);
            if ($index !== false) {
                $swapIndex = $validated['direction'] === 'up' ? $index - 1 : $index + 1;
                if ($swapIndex >= 0 && $swapIndex < $siblings->count()) {
                    $other = $siblings[$swapIndex];
                    $siblings[$index] = $other;
                    $siblings[$swapIndex] = $item;

                    foreach ($siblings as $pos => $nav) {
                        $nav->update(['sort_order' => $pos + 1]);
                    }
                }
            }
        });

        $this->clearCache();

        return back()->with('success', 'Navigation order updated.');
    }

    /**
     * Remove a navigation item.
     */
    public function destroy(int $id): RedirectResponse
    {
        $this->ensureNationalAccess();
        $item = NavigationItem::findOrFail($id);
        $label = $item->label;
        $group = $item->group;
        $item->delete();
        $this->clearCache();
        AdminAuditLogger::record('navigation.item_deleted', 'navigation_item', $id, null, [
            'label' => $label,
            'group' => $group,
        ]);

        return back()->with('success', 'Navigation item deleted.');
    }

    /**
     * Save which categories appear in the Landing Main Menu (strictly checkmark-driven).
     */
    public function updateMenuCategories(Request $request): RedirectResponse
    {
        $this->ensureNationalAccess();

        $validated = $request->validate([
            'menu_category_ids' => ['nullable', 'array'],
            'menu_category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        $checkedIds = array_map('intval', $validated['menu_category_ids'] ?? []);

        \Illuminate\Support\Facades\DB::transaction(function () use ($checkedIds): void {
            Category::whereNull('city_id')->update(['show_in_menu' => false]);
            if (!empty($checkedIds)) {
                Category::whereNull('city_id')->whereIn('id', $checkedIds)->update(['show_in_menu' => true]);
            }

            // Remove legacy non-custom-page manual main nav items while preserving custom pages
            NavigationItem::where('group', 'main')->where('type', '!=', 'custom_page')->delete();
        });

        Cache::forget('menu_categories');
        $this->clearCache();
        AdminAuditLogger::record('navigation.menu_updated', 'navigation', null, null, [
            'category_ids' => $checkedIds,
        ]);

        return back()->with('success', 'Main menu categories updated.');
    }

    /**
     * Update the bottom Cities Box visibility, title, and which cities appear in the nav drawer.
     */
    public function updateCitiesBox(Request $request): RedirectResponse
    {
        $this->ensureNationalAccess();

        $validated = $request->validate([
            'nav_show_cities_box' => ['nullable', 'boolean'],
            'nav_cities_box_title' => ['required', 'string', 'max:120'],
            'city_nav_ids' => ['nullable', 'array'],
            'city_nav_ids.*' => ['integer', 'exists:cities,id'],
            'city_orders' => ['nullable', 'array'],
            'city_orders.*' => ['integer', 'min:0'],
        ]);

        Setting::set('nav_show_cities_box', $request->boolean('nav_show_cities_box') ? '1' : '0', 'navigation');
        Setting::set('nav_cities_box_title', $validated['nav_cities_box_title'], 'navigation');

        $selectedIds = array_map('intval', $validated['city_nav_ids'] ?? []);
        $orders = $validated['city_orders'] ?? [];

        foreach (City::all() as $city) {
            $city->fill([
                'show_in_nav' => in_array($city->id, $selectedIds, true),
                'sort_order' => isset($orders[$city->id]) ? (int) $orders[$city->id] : $city->sort_order,
            ]);
            if ($city->isDirty()) {
                $city->save();
            }
        }

        $this->clearCache();
        AdminAuditLogger::record('navigation.cities_box_updated', 'navigation', null, null, [
            'city_nav_ids' => $selectedIds,
        ]);

        return back()->with('success', 'Bottom Cities Box settings updated.');
    }

    private function clearCache(): void
    {
        Cache::forget('menu_categories');
        Cache::forget('all_categories');
        Cache::forget('site_navigation');
        Cache::forget('nav_group_flags');
        Cache::forget('site_settings');
        Cache::forget('nav_box_cities');
        Cache::forget('active_cities_nav');
        Cache::forget('sitemap_xml');
    }
}
