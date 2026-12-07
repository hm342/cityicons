<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ScopesToAllowedCities;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\SlugGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class CategoryController extends Controller
{
    use ScopesToAllowedCities;

    public function index(Request $request)
    {
        $activeCityId = $this->effectiveAdminCityId();
        $allowed = $this->allowedCityIds();

        $query = Category::withCount(['articles', 'people'])->with('city')->orderBy('sort_order')->orderBy('name');

        if ($allowed !== null) {
            if ($activeCityId && in_array($activeCityId, $allowed, true)) {
                $query->where('city_id', $activeCityId);
            } else {
                $query->whereIn('city_id', $allowed);
            }
        } elseif ($activeCityId) {
            $query->where('city_id', $activeCityId);
        }

        if ($request->filled('type') && in_array($request->type, ['article', 'person'], true)) {
            $query->where('type', $request->type);
        }

        $categories = $query->get();
        $cities = $this->accessibleCities();

        return view('admin.categories.index', compact('categories', 'activeCityId', 'cities'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'in:article,person'],
            'color' => ['nullable', 'string', 'max:7'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'is_active' => ['boolean'],
            'show_in_menu' => ['boolean'],
        ]);
        $validated['type'] = $validated['type'] ?? $category->type ?? 'article';

        $user = Auth::user();
        $activeCityId = $this->effectiveAdminCityId();

        if (!$user->hasAllCitiesAccess()) {
            $validated['city_id'] = $this->resolveSubmittedCityId($validated['city_id'] ?? null);
        } elseif ($request->has('is_global')) {
            $validated['city_id'] = $request->boolean('is_global')
                ? null
                : ($validated['city_id'] ?? $activeCityId);
        } elseif ($request->has('city_id')) {
            $validated['city_id'] = !empty($validated['city_id']) ? (int) $validated['city_id'] : null;
        } elseif ($activeCityId) {
            $validated['city_id'] = $activeCityId;
        } else {
            $validated['city_id'] = null;
        }

        $validated['slug'] = SlugGenerator::unique(Category::class, $validated['name']);
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['show_in_menu'] = $validated['city_id'] === null && $request->boolean('show_in_menu', false);
        Category::create($validated);

        Cache::forget('all_categories');
        Cache::forget('site_navigation');

        return back()->with('success', 'Category created successfully.');
    }

    public function update(Request $request, $id)
    {
        $category = Category::findOrFail($id);
        if (!Auth::user()->hasAllCitiesAccess()) {
            $this->authorizeCityAccess($category->city_id ? (int) $category->city_id : null);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'in:article,person'],
            'color' => ['nullable', 'string', 'max:7'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'is_active' => ['boolean'],
            'show_in_menu' => ['boolean'],
        ]);
        $validated['type'] = $validated['type'] ?? $category->type ?? 'article';

        $user = Auth::user();
        $activeCityId = $this->effectiveAdminCityId();
        if (!$user->hasAllCitiesAccess()) {
            $validated['city_id'] = $category->city_id ?: $activeCityId;
        } elseif ($request->has('is_global')) {
            $validated['city_id'] = $request->boolean('is_global') ? null : ($validated['city_id'] ?? $category->city_id ?? $activeCityId);
        } elseif ($request->has('city_id')) {
            $validated['city_id'] = !empty($validated['city_id']) ? (int) $validated['city_id'] : null;
        }

        $effectiveScopeCityId = array_key_exists('city_id', $validated) ? $validated['city_id'] : $category->city_id;

        $validated['slug'] = SlugGenerator::unique(Category::class, $validated['name'], $category->id);
        $validated['is_active'] = $request->boolean('is_active', $category->is_active);
        $validated['show_in_menu'] = $effectiveScopeCityId === null
            ? ($request->has('show_in_menu') ? $request->boolean('show_in_menu') : (bool) $category->show_in_menu)
            : false;
        $category->update($validated);

        Cache::forget('all_categories');
        Cache::forget('menu_categories');
        Cache::forget('site_navigation');

        return back()->with('success', 'Category updated successfully.');
    }

    public function toggleMenu($id)
    {
        $this->ensureAllCitiesAccess();
        $category = Category::findOrFail($id);
        if ($category->city_id !== null) {
            return back()->with('error', 'Only All-Cities (Global) categories can appear in the National Main Menu.');
        }

        $category->update(['show_in_menu' => !$category->show_in_menu]);

        Cache::forget('all_categories');
        Cache::forget('menu_categories');
        Cache::forget('site_navigation');

        $state = $category->show_in_menu ? 'added to' : 'removed from';

        return back()->with('success', "'{$category->name}' {$state} National Main Menu.");
    }

    public function destroy($id)
    {
        $category = Category::findOrFail($id);
        if (!Auth::user()->hasAllCitiesAccess()) {
            $this->authorizeCityAccess($category->city_id ? (int) $category->city_id : null);
        }
        $category->delete();

        Cache::forget('all_categories');
        Cache::forget('site_navigation');

        return back()->with('success', 'Category deleted.');
    }
}
