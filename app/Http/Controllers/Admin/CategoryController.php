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

    public function index()
    {
        $activeCityId = $this->effectiveAdminCityId();
        $allowed = $this->allowedCityIds();

        $query = Category::withCount(['articles', 'people'])->with('city')->orderBy('sort_order');

        if ($allowed !== null) {
            if ($activeCityId && in_array($activeCityId, $allowed, true)) {
                $query->where('city_id', $activeCityId);
            } else {
                $query->whereIn('city_id', $allowed);
            }
        } elseif ($activeCityId) {
            $query->where('city_id', $activeCityId);
        }

        $categories = $query->get();

        return view('admin.categories.index', compact('categories', 'activeCityId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:article,person'],
            'color' => ['nullable', 'string', 'max:7'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'is_active' => ['boolean'],
        ]);

        $user = Auth::user();
        $activeCityId = $this->effectiveAdminCityId();

        if (!$user->hasAllCitiesAccess()) {
            $validated['city_id'] = $activeCityId;
        } elseif ($activeCityId && !$request->boolean('is_global')) {
            $validated['city_id'] = $activeCityId;
        }

        $validated['slug'] = SlugGenerator::unique(Category::class, $validated['name']);
        $validated['is_active'] = $request->boolean('is_active', true);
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
            'type' => ['required', 'in:article,person'],
            'color' => ['nullable', 'string', 'max:7'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'is_active' => ['boolean'],
        ]);

        $user = Auth::user();
        $activeCityId = $this->effectiveAdminCityId();
        if (!$user->hasAllCitiesAccess()) {
            $validated['city_id'] = $category->city_id ?: $activeCityId;
        } elseif ($request->has('is_global')) {
            $validated['city_id'] = $request->boolean('is_global') ? null : ($validated['city_id'] ?? $category->city_id ?? $activeCityId);
        }

        $validated['slug'] = SlugGenerator::unique(Category::class, $validated['name'], $category->id);
        $validated['is_active'] = $request->boolean('is_active', $category->is_active);
        $category->update($validated);

        Cache::forget('all_categories');
        Cache::forget('site_navigation');

        return back()->with('success', 'Category updated successfully.');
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
